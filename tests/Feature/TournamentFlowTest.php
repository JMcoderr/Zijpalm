<?php

use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('plays a football pool from group matches through the final and leaderboard', function () {
    $start = now()->addWeek()->startOfHour();
    $tournament = Tournament::create(['name' => 'Acceptatiepoule', 'team_count' => 8, 'starts_at' => $start]);
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    foreach (['A', 'B'] as $name) {
        $group = $tournament->groups()->create(['name' => $name]);
        foreach (range(1, 4) as $number) {
            $tournament->teams()->create(['name' => $name.$number, 'tournament_group_id' => $group->id]);
        }
    }

    $this->actingAs($admin)->post(route('admin.tournaments.schedule.generate', $tournament))
        ->assertSessionHas('success');
    $groupMatches = $tournament->matches()->where('stage', 'group')->orderBy('match_number')->get();
    expect($groupMatches)->toHaveCount(12);
    $first = $groupMatches->first();

    $predict = fn (TournamentMatch $match, int $home, int $away) => $this->actingAs($member)
        ->put(route('football-pool.matches.predictions.store', [$tournament, $match]), [
            'predicted_home_score_'.$match->id => $home,
            'predicted_away_score_'.$match->id => $away,
        ]);
    $finalize = fn (TournamentMatch $match) => $this->actingAs($admin)
        ->put(route('admin.tournaments.matches.result', [$tournament, $match]), [
            'home_score_'.$match->id => 2,
            'away_score_'.$match->id => 1,
            'finalize_result_'.$match->id => 1,
        ])->assertSessionHas('success');

    $this->actingAs($member)->post(route('football-pool.join', $tournament), [
        'display_name_'.$tournament->id => 'PouleSpeler',
    ])->assertSessionHasNoErrors();
    $predict($first, 2, 1)->assertSessionHas('success');

    $this->travelTo($first->kickoff);
    $predict($first, 0, 0)->assertSessionHas('error', 'De deadline voor deze voorspelling is verstreken.');
    $this->assertDatabaseHas('tournament_predictions', ['match_id' => $first->id, 'home_score' => 2, 'away_score' => 1]);

    $this->travelTo($groupMatches->last()->kickoff->addHour());
    foreach ($groupMatches as $match) {
        $finalize($match);
    }

    $this->post(route('admin.tournaments.knockout.generate', $tournament))->assertSessionHas('success');
    $knockout = $tournament->matches()->where('stage', 'knockout')->get();
    $semifinals = $knockout->where('round_number', 1);
    expect($semifinals)->toHaveCount(2);
    $final = $knockout->where('round_number', 2)->sole();
    expect($final->home_team_id)->toBeNull()->and($final->away_team_id)->toBeNull();

    $this->travelTo($semifinals->first()->kickoff->addHour());
    foreach ($semifinals as $match) {
        $finalize($match);
    }

    $final->refresh();
    $winnerIds = $semifinals->pluck('home_team_id')->all();
    expect([$final->home_team_id, $final->away_team_id])->toEqualCanonicalizing($winnerIds);
    $predict($final, 2, 1)->assertSessionHas('success');
    $this->travelTo($final->kickoff->addHour());
    $finalize($final);

    $participant = $tournament->participants()->sole();
    expect($participant->predictions()->sum('points'))->toEqual(8);
    $this->actingAs($member)->get(route('football-pool.leaderboard', $tournament))
        ->assertOk()
        ->assertSeeTextInOrder(['Jij', '8 punten']);

    $this->post(route('logout'));
    $this->assertGuest();
    $this->get(route('football-pool.leaderboard', $tournament))
        ->assertOk()
        ->assertSeeTextInOrder(['PouleSpeler', '8 punten'])
        ->assertDontSee($member->email);
});

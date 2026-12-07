<?php

use App\Models\Payment;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentParticipant;
use App\Models\User;
use App\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mollie\Api\MollieApiClient;
use Mollie\Laravel\Facades\Mollie;

uses(RefreshDatabase::class);

it('allows admins to set an entry fee from one euro and rejects lower amounts', function () {
    $admin = User::factory()->admin()->create();
    $data = [
        'name' => 'Betaalde poule',
        'team_count' => 8,
        'entry_fee' => '0.99',
    ];

    $this->actingAs($admin)
        ->post(route('admin.tournaments.store'), $data)
        ->assertSessionHasErrors('entry_fee');

    expect(Tournament::query()->count())->toBe(0);

    $this->post(route('admin.tournaments.store'), [
        ...$data,
        'entry_fee' => '1.00',
    ])->assertSessionHasNoErrors();

    expect(Tournament::query()->sole()->entry_fee)->toBe('1.00');
});

it('starts Mollie checkout and keeps a paid tournament signup pending until payment is confirmed', function () {
    $tournament = Tournament::create([
        'name' => 'Betaalde poule',
        'team_count' => 8,
        'entry_fee' => '5.00',
    ]);
    $member = User::factory()->create();

    $endpoint = Mockery::mock();
    $endpoint->shouldReceive('create')->once()->with(Mockery::on(
        fn (array $data) => $data['amount'] === ['currency' => 'EUR', 'value' => '5.00']
            && $data['description'] === "Inschrijving voor voetbalpoule '{$tournament->name}'",
    ))->andReturn((object) ['id' => 'tr_pool_entry_fee']);
    $endpoint->shouldReceive('get')->once()->with('tr_pool_entry_fee')->andReturn((object) [
        '_links' => (object) ['checkout' => (object) ['href' => 'https://example.com/checkout']],
    ]);
    $client = Mockery::mock(MollieApiClient::class);
    $client->payments = $endpoint;
    Mollie::shouldReceive('api')->twice()->andReturn($client);

    $this->actingAs($member)
        ->post(route('football-pool.join', $tournament), [
            'display_name_'.$tournament->id => 'PouleSpeler',
        ])
        ->assertSessionHasNoErrors()
        ->assertStatus(303)
        ->assertRedirect('https://example.com/checkout');

    $participant = $tournament->participants()->sole();
    expect($participant->is_paid)->toBeFalse()
        ->and($participant->payments()->sole()->price)->toBe('5.00')
        ->and($participant->payments()->sole()->tournament_participant_id)->toBe($participant->id);

    $this->get(route('football-pool.index'))
        ->assertOk()
        ->assertSee('Je betaling is nog niet afgerond')
        ->assertSee('0 deelnemers')
        ->assertDontSee('Je doet mee');

    $match = $tournament->matches()->create([
        'match_number' => 1,
        'kickoff' => now()->addDay(),
    ]);
    $this->put(route('football-pool.matches.predictions.store', [$tournament, $match]), [])
        ->assertRedirect(route('football-pool.matches', $tournament))
        ->assertSessionHas('error', 'Meld je eerst aan voor dit toernooi voordat je een voorspelling invoert.');
});

it('reuses an existing Mollie checkout for an unpaid football pool signup', function () {
    $tournament = Tournament::create([
        'name' => 'Betaalde poule',
        'team_count' => 8,
        'entry_fee' => '5.00',
    ]);
    $member = User::factory()->create();
    $participant = TournamentParticipant::create([
        'tournament_id' => $tournament->id,
        'user_id' => $member->id,
        'display_name' => 'PouleSpeler',
        'is_paid' => false,
    ]);
    $payment = Payment::create([
        'mollieId' => 'tr_pool_retry',
        'tournament_participant_id' => $participant->id,
        'description' => 'Inschrijving voetbalpoule',
        'status' => PaymentStatus::pending,
        'price' => '5.00',
    ]);

    $endpoint = Mockery::mock();
    $endpoint->shouldReceive('get')->once()->with($payment->mollieId)->andReturn((object) [
        'status' => 'open',
        '_links' => (object) ['checkout' => (object) ['href' => 'https://example.com/retry-checkout']],
    ]);
    $client = Mockery::mock(MollieApiClient::class);
    $client->payments = $endpoint;
    Mollie::shouldReceive('api')->once()->andReturn($client);

    $this->actingAs($member)
        ->post(route('football-pool.join', $tournament), [
            'display_name_'.$tournament->id => 'PouleSpeler',
        ])
        ->assertSessionHasNoErrors()
        ->assertStatus(303)
        ->assertRedirect('https://example.com/retry-checkout');

    expect($participant->payments()->count())->toBe(1)
        ->and($participant->fresh()->is_paid)->toBeFalse();
});

it('confirms a football pool participant after Mollie reports the correct payment as paid', function () {
    $tournament = Tournament::create([
        'name' => 'Betaalde poule',
        'team_count' => 8,
        'entry_fee' => '5.00',
    ]);
    $participant = TournamentParticipant::create([
        'tournament_id' => $tournament->id,
        'user_id' => User::factory()->create()->id,
        'display_name' => 'PouleSpeler',
        'is_paid' => false,
    ]);
    $payment = Payment::create([
        'mollieId' => 'tr_pool_paid',
        'tournament_participant_id' => $participant->id,
        'description' => 'Inschrijving voetbalpoule',
        'status' => PaymentStatus::pending,
        'price' => '5.00',
    ]);

    $remotePayment = Mockery::mock();
    $remotePayment->id = $payment->mollieId;
    $remotePayment->amount = (object) ['currency' => 'EUR', 'value' => '5.00'];
    $remotePayment->status = 'paid';
    $remotePayment->paidAt = now()->toIso8601String();
    $remotePayment->shouldReceive('isPaid')->once()->andReturn(true);
    $endpoint = Mockery::mock();
    $endpoint->shouldReceive('get')->once()->with($payment->mollieId)->andReturn($remotePayment);
    $client = Mockery::mock(MollieApiClient::class);
    $client->payments = $endpoint;
    Mollie::shouldReceive('api')->once()->andReturn($client);

    $this->post(route('payment.webhook'), ['id' => $payment->mollieId])->assertOk();

    expect($participant->fresh()->is_paid)->toBeTrue()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::paid);
});

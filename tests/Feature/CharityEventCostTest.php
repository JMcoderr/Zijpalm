<?php

use App\Models\Activity;
use App\Models\CharityAdmin;
use App\Models\CharityEvent;
use App\Models\CharityEventCost;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('keeps existing activity links when the old table cannot be safely dropped', function () {
    $migration = require database_path('migrations/2026_11_24_160000_drop_charity_activity_links_table.php');
    $migration->down();

    $link = [
        'source_event_id' => 1200,
        'activity_id' => Activity::factory()->create()->id,
    ];
    DB::table('charity_activity_links')->insert($link);

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'Cannot drop charity activity links');
    $this->assertDatabaseHas('charity_activity_links', $link);
});

it('keeps Lief and Leed events and cost periods separate from Zijpalm activities', function () {
    $event = CharityEvent::create([
        'source_event_id' => 1201,
        'title' => 'Support visit',
    ]);

    $cost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '125.50',
        'start_date' => '2026-01-01 00:00:00',
        'end_date' => null,
    ]);

    expect($event->fresh()->eventCosts->sole()->is($cost))->toBeTrue()
        ->and($cost->fresh()->event->is($event))->toBeTrue()
        ->and($cost->amount)->toBe('125.50')
        ->and($cost->end_date)->toBeNull()
        ->and(Schema::hasTable('charity_activity_links'))->toBeFalse();
});

it('does not allow duplicate source event IDs', function () {
    CharityEvent::create([
        'source_event_id' => 1202,
        'title' => 'First event',
    ]);

    expect(fn () => CharityEvent::create([
        'source_event_id' => 1202,
        'title' => 'Second event',
    ]))->toThrow(QueryException::class);
});

it('does not allow duplicate event titles', function () {
    CharityEvent::create([
        'source_event_id' => 1204,
        'title' => 'Repeated title',
    ]);

    expect(fn () => CharityEvent::create([
        'source_event_id' => 1205,
        'title' => 'Repeated title',
    ]))->toThrow(QueryException::class);
});

it('prevents deleting an event while its cost history exists', function () {
    $event = CharityEvent::create([
        'source_event_id' => 1203,
        'title' => 'Event with cost history',
    ]);

    CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '10.00',
        'start_date' => '2026-01-01 00:00:00',
    ]);

    expect(fn () => $event->delete())->toThrow(QueryException::class);
});

it('keeps events and cost history when rolling back would remove data', function () {
    $events = require database_path('migrations/2026_11_24_160100_create_charity_events_table.php');
    $costs = require database_path('migrations/2026_11_24_160200_create_charity_event_costs_table.php');
    $event = CharityEvent::create(['title' => 'Event to keep']);
    $cost = $event->eventCosts()->create(['amount' => '12.50', 'start_date' => '2026-01-01 00:00:00']);

    expect(fn () => $costs->down())->toThrow(RuntimeException::class, 'Cannot roll back charity event costs');
    expect(fn () => $events->down())->toThrow(RuntimeException::class, 'Cannot roll back charity events');
    $this->assertModelExists($event);
    $this->assertModelExists($cost);
});

it('only lets Lief and Leed superadmins open the cost overview', function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    $overview = route('charity.event-costs.index');
    $store = route('charity.event-costs.store');
    $login = route('charity.login');

    $this->get($overview)->assertRedirect($login);
    $this->post($store)->assertRedirect($login);

    $admin = CharityAdmin::create(['employee' => 'employee@example.test']);
    $this->withSession([
        'charity_magic' => [
            'email' => $admin->employee,
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->get($overview)->assertForbidden();

    $this->post($store)->assertForbidden();
    $this->get($login)->assertDontSee($overview);

    $admin->forceFill(['super' => now()])->save();

    $this->get($login)->assertSee($overview);
    $this->get($overview)->assertOk()->assertSeeText('Er zijn nog geen bedragen ingesteld.');
});

it('shows earlier and upcoming amounts with their own dates', function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    $admin = CharityAdmin::create(['employee' => 'employee@example.test']);
    $admin->forceFill(['super' => now()])->save();
    $event = CharityEvent::create(['title' => 'Voorbeeldgelegenheid']);
    $event->eventCosts()->create([
        'amount' => '25.00',
        'start_date' => '2025-01-01 09:00:00',
        'end_date' => '2025-06-01 09:00:00',
    ]);
    $event->eventCosts()->create([
        'amount' => '37.50',
        'start_date' => '2099-06-01 12:00:00',
    ]);

    $this->withSession([
        'charity_magic' => [
            'email' => $admin->employee,
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->get(route('charity.event-costs.index'))
        ->assertOk()
        ->assertSeeTextInOrder([
            'Voorbeeldgelegenheid', '37,50', 'Geldig vanaf: 01-06-2099', 'Geen einddatum',
            'Voorbeeldgelegenheid', '25,00', 'Geldig vanaf: 01-01-2025', 'Geldig tot: 01-06-2025',
        ])->assertDontSeeText('01-06-2099 14:00');
});

it('adds an amount between adjacent periods using Dutch dates without changing the existing amounts', function () {
    $this->travelTo(Carbon::parse('2026-03-27 12:00:00', 'UTC'));
    signInAsCharityEventCostSuperadmin($this);

    $event = CharityEvent::create(['title' => 'Voorbeeldgelegenheid']);
    $previous = $event->eventCosts()->create([
        'amount' => '25.00',
        'start_date' => '2025-01-01 00:00:00',
        'end_date' => '2026-03-28 23:00:00',
    ]);
    $next = $event->eventCosts()->create([
        'amount' => '40.00',
        'start_date' => '2026-03-29 22:00:00',
    ]);

    $this->followingRedirects()->post(route('charity.event-costs.store'), [
        'charity_event_id' => $event->id,
        'amount' => '37.50',
        'start_date' => '2026-03-29',
        'end_date' => '2026-03-30',
    ])->assertOk()
        ->assertSeeText('Het bedrag is toegevoegd.')
        ->assertSeeTextInOrder(['37,50', 'Geldig vanaf: 29-03-2026', 'Geldig tot: 30-03-2026']);

    $this->assertDatabaseHas('charity_event_costs', [
        'charity_event_id' => $event->id,
        'amount' => 37.50,
        'start_date' => '2026-03-28 23:00:00',
        'end_date' => '2026-03-29 22:00:00',
    ]);
    $this->assertDatabaseHas('charity_event_costs', [
        'id' => $previous->id,
        'amount' => 25,
        'end_date' => '2026-03-28 23:00:00',
    ]);
    $this->assertDatabaseHas('charity_event_costs', [
        'id' => $next->id,
        'amount' => 40,
        'start_date' => '2026-03-29 22:00:00',
        'end_date' => null,
    ]);
});

it('rejects invalid input and overlapping periods without writing a cost', function () {
    $this->travelTo(Carbon::parse('2026-03-27 12:00:00', 'UTC'));
    signInAsCharityEventCostSuperadmin($this);

    $event = CharityEvent::create(['title' => 'Voorbeeldgelegenheid']);
    $event->eventCosts()->create([
        'amount' => '25.00',
        'start_date' => '2026-03-28 23:00:00',
    ]);

    $this->from(route('charity.event-costs.index'))
        ->post(route('charity.event-costs.store'), [
            'charity_event_id' => $event->id,
            'amount' => '37.50',
            'start_date' => '2026-03-30',
        ])->assertRedirect(route('charity.event-costs.index'))
        ->assertSessionHasErrors(['start_date' => 'Deze periode overlapt met een bestaand bedrag voor deze gelegenheid.']);

    $this->get(route('charity.event-costs.index'))
        ->assertSeeText('Deze periode overlapt met een bestaand bedrag voor deze gelegenheid.');

    $this->post(route('charity.event-costs.store'), [
        'charity_event_id' => $event->id + 1,
        'amount' => '37.555',
        'start_date' => '2026-03-26',
        'end_date' => '2026-03-25',
    ])->assertSessionHasErrors(['charity_event_id', 'amount', 'start_date', 'end_date']);

    $this->assertDatabaseCount('charity_event_costs', 1);
});

it('allows an open-ended amount for a different occasion in the same period', function () {
    $this->travelTo(Carbon::parse('2026-03-27 12:00:00', 'UTC'));
    signInAsCharityEventCostSuperadmin($this);

    $otherEvent = CharityEvent::create(['title' => 'Andere gelegenheid']);
    $otherEvent->eventCosts()->create([
        'amount' => '25.00',
        'start_date' => '2025-01-01 00:00:00',
    ]);

    $event = CharityEvent::create(['title' => 'Voorbeeldgelegenheid']);
    $this->post(route('charity.event-costs.store'), [
        'charity_event_id' => $event->id,
        'amount' => '37.50',
        'start_date' => '2026-03-30',
        'end_date' => '',
    ])->assertRedirect(route('charity.event-costs.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('charity_event_costs', [
        'charity_event_id' => $event->id,
        'amount' => 37.50,
        'start_date' => '2026-03-29 22:00:00',
        'end_date' => null,
    ]);
});

function signInAsCharityEventCostSuperadmin(\Tests\TestCase $test): void
{
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    $admin = CharityAdmin::create(['employee' => 'employee@example.test']);
    $admin->forceFill(['super' => now()])->save();
    $test->withSession([
        'charity_magic' => [
            'email' => $admin->employee,
            'expires_at' => now()->addHour()->timestamp,
        ],
    ]);
}

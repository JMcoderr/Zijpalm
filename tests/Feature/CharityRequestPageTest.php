<?php

use App\CharityRequestStatus;
use App\Mail\CharityRequestReviewedMail;
use App\Models\CharityEvent;
use App\Models\CharityEventCost;
use App\Models\CharityMember;
use App\Models\CharityRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
});

it('redirects visitors without a valid charity session to the separate login', function () {
    $this->get(route('charity.requests.create'))
        ->assertRedirect(route('charity.login'));
});

it('requires a valid charity session before accepting a request', function () {
    $this->post(route('charity.requests.store'))
        ->assertRedirect(route('charity.login'));

    expect(CharityRequest::query()->count())->toBe(0);
});

it('shows active choices and only the member details needed for selection', function () {
    $this->travelTo(now()->startOfDay()->addHours(12));
    $now = now();

    $activeEvent = CharityEvent::create(['title' => 'Active occasion']);
    CharityEventCost::create([
        'charity_event_id' => $activeEvent->id,
        'amount' => '100.00',
        'start_date' => $now,
        'end_date' => $now->copy()->addDay(),
    ]);

    $endingNowEvent = CharityEvent::create(['title' => 'Ended occasion']);
    CharityEventCost::create([
        'charity_event_id' => $endingNowEvent->id,
        'amount' => '100.00',
        'start_date' => $now->copy()->subDay(),
        'end_date' => $now,
    ]);

    $futureEvent = CharityEvent::create(['title' => 'Future occasion']);
    CharityEventCost::create([
        'charity_event_id' => $futureEvent->id,
        'amount' => '100.00',
        'start_date' => $now->copy()->addSecond(),
    ]);

    $activeMember = CharityMember::create([
        'email' => 'private@example.test',
        'full_name' => 'Current Member',
        'dob' => '1985-04-12',
    ]);
    $recentlyDepartedMember = CharityMember::create([
        'email' => 'recent@example.test',
        'full_name' => 'Recently Departed Member',
    ]);
    $recentlyDepartedMember->delete();

    $oldDepartedMember = CharityMember::create([
        'email' => 'old@example.test',
        'full_name' => 'Old Departed Member',
    ]);
    $oldDepartedMember->forceFill(['deleted_at' => $now->copy()->subMonths(4)])->save();

    $response = $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => $now->copy()->addHour()->timestamp,
        ],
    ])->get(route('charity.requests.create'));

    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    $response->assertOk()
        ->assertSee('Active occasion')
        ->assertDontSee('Ended occasion')
        ->assertDontSee('Future occasion')
        ->assertSee('Current Member (ID '.$activeMember->id.')')
        ->assertSee('Recently Departed Member (ID '.$recentlyDepartedMember->id.')')
        ->assertDontSee('Old Departed Member')
        ->assertDontSee('private@example.test')
        ->assertDontSee('1985-04-12')
        ->assertSee(route('charity.requests.store'))
        ->assertSee('name="iban"', false)
        ->assertSee('maxlength="70"', false)
        ->assertSee('name="account_name"', false);
});

it('links an active charity session to the request page', function () {
    $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->get(route('charity.login'))
        ->assertOk()
        ->assertSee(route('charity.requests.create'));
});

it('checks the Dutch milestone window before storing or automatically approving a request', function (bool $autoApprove, string $now, ?string $startDate, ?string $error) {
    config(['services.charity.auto_approve_service_milestones' => $autoApprove]);
    Mail::fake();
    $this->travelTo(\Carbon\CarbonImmutable::parse($now, 'UTC'));
    $event = CharityEvent::create(['title' => '25 jaar in dienst', 'service_milestone_months' => 300]);
    $eventCost = $event->eventCosts()->create(['amount' => '25.00', 'start_date' => now()->subDay()]);
    $member = CharityMember::create(['full_name' => 'Example Recipient', 'years_of_service' => $startDate]);

    $response = $this->withSession([
        'charity_magic' => ['email' => 'employee@example.test', 'expires_at' => now()->addHour()->timestamp],
    ])->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => 'Example Recipient',
        'iban' => 'nl91 abna 0417 1643 00',
    ]);

    if ($error !== null) {
        $response->assertSessionHasErrors(['charity_event_cost_id' => $error]);
        $this->assertDatabaseCount('charity_requests', 0);
        Mail::assertNothingSent();
    } else {
        $response->assertRedirect(route('charity.requests.create'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('charity_requests', [
            'charity_member_id' => $member->id,
            'status' => $autoApprove ? CharityRequestStatus::Accepted->value : CharityRequestStatus::Pending->value,
        ]);

        if ($autoApprove) {
            $response->assertSessionHas('status', 'Je aanvraag voor het dienstjubileum is automatisch goedgekeurd.');
            Mail::assertSent(CharityRequestReviewedMail::class, fn ($mail) => $mail->approved && $mail->hasTo('employee@example.test'));
        } else {
            Mail::assertNothingSent();
        }
    }
})->with([
    'manual review' => [false],
    'automatic approval' => [true],
])->with([
    'one second before the window' => ['2025-12-30 22:59:59', '2001-03-31', 'Je kunt een dienstjubileum aanvragen vanaf drie maanden ervoor tot drie maanden erna.'],
    'first Dutch day in the window' => ['2025-12-30 23:00:00', '2001-03-31', null],
    'last Dutch day in a shorter month' => ['2026-06-30 21:59:59', '2001-03-31', null],
    'one second after the window' => ['2026-06-30 22:00:00', '2001-03-31', 'Je kunt een dienstjubileum aanvragen vanaf drie maanden ervoor tot drie maanden erna.'],
    'unknown start date' => ['2026-03-31 12:00:00', null, 'Er is geen datum indiensttreding bekend. Vraag de beheerder om die aan te vullen.'],
]);

it('does not automatically approve a duplicate milestone across different tariff periods', function (CharityRequestStatus $priorStatus) {
    config(['services.charity.auto_approve_service_milestones' => true]);
    Mail::fake();
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-03-31 12:00:00', 'UTC'));
    $event = CharityEvent::create(['title' => '25 jaar in dienst', 'service_milestone_months' => 300]);
    $oldCost = $event->eventCosts()->create(['amount' => '25.00', 'start_date' => now()->subMonth(), 'end_date' => now()->subDay()]);
    $newCost = $event->eventCosts()->create(['amount' => '30.00', 'start_date' => now()->subDay()]);
    $member = CharityMember::create(['full_name' => 'Example Recipient', 'years_of_service' => '2001-03-31']);
    $prior = new CharityRequest([
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $oldCost->id,
        'requester_email' => 'another@example.test',
    ]);
    $prior->status = $priorStatus;
    $prior->save();

    $response = $this->withSession([
        'charity_magic' => ['email' => 'employee@example.test', 'expires_at' => now()->addHour()->timestamp],
    ])->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $newCost->id,
        'account_name' => 'Example Recipient',
        'iban' => 'NL91ABNA0417164300',
    ]);

    if ($priorStatus === CharityRequestStatus::Rejected) {
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('charity_requests', [
            'charity_event_cost_id' => $newCost->id,
            'status' => CharityRequestStatus::Accepted->value,
        ]);
    } else {
        $response->assertSessionHasErrors('charity_member_id')->assertSessionMissing('_old_input.iban');
        $this->assertDatabaseCount('charity_requests', 1);
        Mail::assertNothingSent();
    }
})->with([
    'pending request' => CharityRequestStatus::Pending,
    'paid request' => CharityRequestStatus::Paid,
    'rejected request' => CharityRequestStatus::Rejected,
]);

it('stores a pending request using the verified session email', function () {
    config(['services.charity.auto_approve_service_milestones' => true]);
    $event = CharityEvent::create(['title' => 'Active occasion']);
    $eventCost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '100.00',
        'start_date' => now()->subDay(),
    ]);
    $member = CharityMember::create([
        'email' => 'recipient@example.test',
        'full_name' => 'Current Member',
    ]);

    $response = $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->post(route('charity.requests.store'), [
        'requester_email' => 'forged@example.test',
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => 'Example Recipient',
        'iban' => 'nl91 abna 0417 1643 00',
    ]);

    $response->assertRedirect(route('charity.requests.create'))
        ->assertSessionHas('status', 'Je aanvraag is opgeslagen en wacht op beoordeling.');

    $request = CharityRequest::query()->sole();
    $storedIban = DB::table('charity_requests')->where('id', $request->id)->value('iban');

    expect($request->requester_email)->toBe('employee@example.test')
        ->and($request->charity_member_id)->toBe($member->id)
        ->and($request->charity_event_cost_id)->toBe($eventCost->id)
        ->and($request->status)->toBe(CharityRequestStatus::Pending)
        ->and($request->account_name)->toBe('Example Recipient')
        ->and($request->iban)->toBe('NL91ABNA0417164300')
        ->and($storedIban)->not->toBe('NL91ABNA0417164300');
});

it('rejects an invalid iban without flashing bank details back to the session', function () {
    $event = CharityEvent::create(['title' => 'Active occasion']);
    $eventCost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '100.00',
        'start_date' => now()->subDay(),
    ]);
    $member = CharityMember::create([
        'email' => 'recipient@example.test',
        'full_name' => 'Current Member',
    ]);

    $response = $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => 'Example Recipient',
        'iban' => 'NL00ABNA0417164300',
    ]);

    $response->assertRedirect()
        ->assertSessionHasErrors('iban');

    expect(session()->getOldInput())
        ->not->toHaveKey('iban')
        ->not->toHaveKey('account_name')
        ->and(CharityRequest::query()->count())->toBe(0);
});

it('allows names up to the SEPA limit and rejects longer names without flashing bank details', function () {
    $event = CharityEvent::create(['title' => 'Active occasion']);
    $eventCost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '100.00',
        'start_date' => now()->subDay(),
    ]);
    $member = CharityMember::create([
        'email' => 'recipient@example.test',
        'full_name' => 'Current Member',
    ]);

    $session = [
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ];
    $validName = str_repeat('A', 70);

    $this->withSession($session)->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => $validName,
        'iban' => 'NL91ABNA0417164300',
    ])
        ->assertRedirect(route('charity.requests.create'))
        ->assertSessionHas('status', 'Je aanvraag is opgeslagen en wacht op beoordeling.');

    expect(CharityRequest::query()->sole()->account_name)->toBe($validName);

    $this->withSession($session)->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => str_repeat('A', 71),
        'iban' => 'NL91ABNA0417164300',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('account_name');

    expect(session()->getOldInput())
        ->not->toHaveKey('account_name')
        ->not->toHaveKey('iban')
        ->and(CharityRequest::query()->count())->toBe(1);
});

it('rejects unavailable members and inactive event costs', function () {
    $event = CharityEvent::create(['title' => 'Ended occasion']);
    $eventCost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '100.00',
        'start_date' => now()->subDays(2),
        'end_date' => now()->subDay(),
    ]);
    $member = CharityMember::create([
        'email' => 'old@example.test',
        'full_name' => 'Old Member',
    ]);
    $member->forceFill(['deleted_at' => now()->subMonths(4)])->save();

    $response = $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => 'Example Recipient',
        'iban' => 'NL91ABNA0417164300',
    ]);

    $response->assertRedirect()
        ->assertSessionHasErrors(['charity_member_id', 'charity_event_cost_id']);

    expect(CharityRequest::query()->count())->toBe(0);
});

it('does not allow a member to submit a request for themselves', function () {
    $event = CharityEvent::create(['title' => 'Active occasion']);
    $eventCost = CharityEventCost::create([
        'charity_event_id' => $event->id,
        'amount' => '100.00',
        'start_date' => now()->subDay(),
    ]);
    $member = CharityMember::create([
        'email' => 'employee@example.test',
        'full_name' => 'Current Employee',
    ]);

    $response = $this->withSession([
        'charity_magic' => [
            'email' => 'employee@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ])->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $eventCost->id,
        'account_name' => 'Current Employee',
        'iban' => 'NL91ABNA0417164300',
    ]);

    $response->assertRedirect()
        ->assertSessionHasErrors('charity_member_id');

    expect(CharityRequest::query()->count())->toBe(0);
});

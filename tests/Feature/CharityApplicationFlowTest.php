<?php

use App\CharityRequestStatus;
use App\Mail\CharityMagicLinkMail;
use App\Mail\CharityRequestReviewedMail;
use App\Models\CharityAdmin;
use App\Models\CharityEvent;
use App\Models\CharityMember;
use App\Models\CharityPaymentBatch;
use App\Models\CharityRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('lets a regular Lief & Leed administrator take a request from review through payment confirmation', function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    Mail::fake();

    $member = CharityMember::create(['full_name' => 'Voorbeeldlid', 'email' => 'member@example.test']);
    $requester = CharityMember::create(['full_name' => 'Voorbeeldaanvrager', 'email' => 'employee@example.test']);
    $event = CharityEvent::create(['title' => 'Voorbeeldgelegenheid']);
    $cost = $event->eventCosts()->create(['amount' => '37.50', 'start_date' => now()->subDay()]);
    $admin = CharityAdmin::create(['employee' => 'admin@example.test']);

    $signIn = function (string $email): void {
        $this->post(route('charity.magic.send'), ['email' => $email])
            ->assertRedirect(route('charity.login'))
            ->assertSessionHasNoErrors();

        $mail = Mail::sent(CharityMagicLinkMail::class, fn (CharityMagicLinkMail $mail): bool => $mail->hasTo($email))->sole();
        $this->get($mail->url)->assertOk();
        $this->post($mail->url)->assertRedirect(route('charity.login'))
            ->assertSessionHas('charity_magic.email', $email);
    };

    $signIn($requester->email);
    $this->get(route('charity.requests.create'))->assertOk()->assertSeeText($event->title);
    $this->post(route('charity.requests.store'), [
        'charity_member_id' => $member->id,
        'charity_event_cost_id' => $cost->id,
        'account_name' => 'Voorbeeldlid',
        'iban' => 'NL91ABNA0417164300',
    ])->assertRedirect(route('charity.requests.create'))->assertSessionHasNoErrors();

    $request = CharityRequest::query()->sole();
    expect($request->status)->toBe(CharityRequestStatus::Pending);
    $this->get(route('charity.requests.review'))->assertForbidden();
    $this->post(route('charity.logout'))->assertRedirect(route('charity.login'));

    $signIn($admin->employee);
    $this->patch(route('charity.requests.review.update', $request), [
        'status' => CharityRequestStatus::Accepted->value,
    ])->assertRedirect(route('charity.requests.review'))->assertSessionHas('status', 'Aanvraag goedgekeurd.');

    Mail::assertSent(CharityRequestReviewedMail::class, fn (CharityRequestReviewedMail $mail): bool => $mail->hasTo($requester->email) && $mail->approved);

    $this->post(route('charity.requests.payment-details'), [
        'debtor_name' => 'Voorbeeldvereniging',
        'debtor_iban' => 'BE68539007547034',
        'execution_date' => now()->addDay()->toDateString(),
    ])->assertRedirect(route('charity.requests.payment-overview'))->assertSessionHasNoErrors();

    $download = $this->post(route('charity.requests.payment-export'))->assertOk()->assertDownload();
    $batch = CharityPaymentBatch::query()->sole();
    expect($download->streamedContent())->toContain('<CtrlSum>37.50</CtrlSum>')
        ->and($request->fresh()->status)->toBe(CharityRequestStatus::Exported)
        ->and($request->fresh()->paid_at)->toBeNull();

    $this->get(route('charity.requests.payment-batches.download', $batch))->assertOk()->assertDownload();

    $this->post(route('charity.requests.payment-batches.confirm', $batch))
        ->assertRedirect(route('charity.requests.payment-overview'))
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe(CharityRequestStatus::Paid)
        ->and($request->paid_at)->not->toBeNull()
        ->and($request->iban)->toBeNull()
        ->and($request->account_name)->toBeNull();
    $this->get(route('charity.requests.payment-batches.download', $batch))->assertGone();
    $this->get(route('charity.requests.payment-report'))->assertDownload('lief-en-leed-betaald.xlsx');
});

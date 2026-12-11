<?php

use App\Models\CharityAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    $this->admin = CharityAdmin::create(['employee' => 'admin@example.test']);
    $this->withSession([
        'charity_magic' => ['email' => $this->admin->employee, 'expires_at' => now()->addHour()->timestamp],
    ]);
});

it('lets ordinary administrators open the guide from the Lief and Leed page', function () {
    $this->get(route('charity.login'))
        ->assertOk()
        ->assertSee(route('charity.guide'))
        ->assertSeeText('Stap-voor-stap uitleg');

    $this->get(route('charity.guide'))
        ->assertOk()
        ->assertSeeText('Aanvragen beoordelen')
        ->assertSeeText('Leden beheren')
        ->assertSeeText('Een betaalbestand maken');
});

it('shows the guide before member management for superadministrators', function () {
    $this->admin->forceFill(['super' => now()])->save();

    $html = $this->get(route('charity.login'))->assertOk()->getContent();
    $guidePosition = strpos($html, route('charity.guide'));
    $membersPosition = strpos($html, route('charity.members.index'));

    expect($guidePosition)->not->toBeFalse()
        ->and($membersPosition)->not->toBeFalse()
        ->and($guidePosition)->toBeLessThan($membersPosition);

    $this->get(route('charity.guide'))->assertOk();
});

it('does not expose the guide to users without charity admin access', function () {
    $this->withSession([
        'charity_magic' => ['email' => 'employee@example.test', 'expires_at' => now()->addHour()->timestamp],
    ]);

    $this->get(route('charity.login'))->assertOk()->assertDontSee(route('charity.guide'));
    $this->get(route('charity.guide'))->assertForbidden();
});

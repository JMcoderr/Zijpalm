<?php

use App\Models\CharityAdmin;
use App\Models\CharityEvent;
use App\Models\CharitySetting;
use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.charity_magic_links.allowed_domains' => ['example.test'],
        'services.charity.participants_url' => 'https://82393.afasinsite.nl/hrm-a-z/lief-en-leed',
    ]);
});

function charitySettingsSession(): array
{
    return [
        'charity_magic' => [
            'email' => 'admin@example.test',
            'expires_at' => now()->addHour()->timestamp,
        ],
    ];
}

function seedCharityPageContent(): void
{
    foreach (['banner', 'info', 'bijdragen', 'deelnemers', 'contact'] as $block) {
        Content::forceCreate([
            'name' => 'lief-en-leed-'.$block,
            'type' => 'text',
            'title' => 'Lief en leed',
            'text' => '',
        ]);
    }
}

it('shows only the current rates on the Zijpalm charity page', function () {
    seedCharityPageContent();
    $event = CharityEvent::create(['title' => 'Dienstjubileum']);
    $changeover = now()->addDay()->startOfDay();
    $event->eventCosts()->create(['amount' => '31.25', 'start_date' => now()->subDay(), 'end_date' => $changeover]);
    $event->eventCosts()->create(['amount' => '47.50', 'start_date' => $changeover]);

    $this->get(route('information.charity'))->assertOk()
        ->assertSeeText('Dienstjubileum')->assertSeeText('31,25')->assertDontSeeText('47,50');

    $this->travelTo($changeover);
    $this->get(route('information.charity'))->assertOk()
        ->assertSeeText('47,50')->assertDontSeeText('31,25');
});

it('can show the stored CMS contributions instead of the generated rates', function () {
    config(['services.charity.show_cms_contributions' => true]);
    seedCharityPageContent();
    Content::where('name', 'lief-en-leed-bijdragen')->update([
        'text' => 'Voor 25 jaar in dienst geldt de bijdrage uit het testoverzicht.',
    ]);
    CharityEvent::create(['title' => 'Actief tarief voorbeeld'])
        ->eventCosts()->create(['amount' => '37.50', 'start_date' => now()->subDay()]);

    $this->get(route('information.charity'))
        ->assertOk()
        ->assertSeeText('Voor 25 jaar in dienst geldt de bijdrage uit het testoverzicht.')
        ->assertDontSeeText('Actief tarief voorbeeld')
        ->assertDontSeeText('37,50');
});

it('lets a charity admin change the public participants link from settings', function () {
    CharityAdmin::create(['employee' => 'admin@example.test']);
    $participantsLink = 'https://example.test/medewerkers/lief-en-leed';

    $this->withSession(charitySettingsSession())
        ->get(route('charity.settings'))
        ->assertOk()
        ->assertSee('Deelnemerslink')
        ->assertSee('https://82393.afasinsite.nl/hrm-a-z/lief-en-leed');

    $this->put(route('charity.settings.participant-link.update'), [
        'participants_link' => $participantsLink,
    ])
        ->assertRedirect(route('charity.settings'))
        ->assertSessionHas('status', 'De deelnemerslink is aangepast.');

    expect(CharitySetting::participantsLink())->toBe($participantsLink);

    seedCharityPageContent();
    $this->get(route('information.charity'))
        ->assertOk()
        ->assertSee('href="'.$participantsLink.'"', false)
        ->assertSee('rel="noopener noreferrer"', false);

    $this->get(route('charity.login'))
        ->assertOk()
        ->assertSee(route('charity.settings'));
});

it('requires a current charity admin session to change the participants link', function () {
    $this->get(route('charity.settings'))
        ->assertRedirect(route('charity.login'));

    $this->withSession(charitySettingsSession())
        ->get(route('charity.settings'))
        ->assertForbidden();

    $this->withSession(charitySettingsSession())
        ->put(route('charity.settings.participant-link.update'), [
            'participants_link' => 'https://example.test/participants',
        ])
        ->assertForbidden();
});

it('accepts only valid HTTPS participants links', function (string $link) {
    CharityAdmin::create(['employee' => 'admin@example.test']);

    $this->withSession(charitySettingsSession())
        ->put(route('charity.settings.participant-link.update'), [
            'participants_link' => $link,
        ])
        ->assertSessionHasErrors('participants_link');

    expect(CharitySetting::query()->count())->toBe(0);
})->with([
    'plain HTTP' => 'http://example.test/participants',
    'javascript scheme' => 'javascript:alert(1)',
    'invalid URL' => 'not-a-url',
]);

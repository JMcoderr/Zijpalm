<?php

use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links the public charity page to the internal request form', function () {
    foreach (['banner', 'info', 'bijdragen', 'deelnemers', 'contact'] as $block) {
        Content::forceCreate([
            'name' => 'lief-en-leed-'.$block,
            'type' => 'text',
            'title' => 'Lief en leed',
            'text' => '',
        ]);
    }

    $this->get(route('information.charity'))
        ->assertOk()
        ->assertSee('href="'.route('charity.requests.create').'"', false)
        ->assertSee('href="https://82393.afasinsite.nl/hrm-a-z/lief-en-leed"', false)
        ->assertDontSee('liefenleed.zijpalm.nl', false);

    $this->get(route('charity.requests.create'))
        ->assertRedirect(route('charity.login'));
});

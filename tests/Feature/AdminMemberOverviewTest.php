<?php

use App\Models\CharityMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('counts active Lief and Leed members separately even when searching', function () {
    $admin = User::factory()->admin()->create();
    CharityMember::create(['full_name' => 'Actief lid']);
    CharityMember::create(['full_name' => 'Vertrokken lid'])->delete();

    $this->actingAs($admin)
        ->get(route('admin.users', ['zoek' => 'nietgevonden']))
        ->assertOk()
        ->assertViewHas('charityMemberCount', 1)
        ->assertSee('Lief & Leed-leden')
        ->assertDontSee('Actief lid');
});

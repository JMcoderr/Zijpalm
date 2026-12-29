<?php

use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('keeps the minimum height on the content so the background can grow with the page', function () {
    $html = Blade::render('<x-page-wrapper page="Background test">Test content</x-page-wrapper>');

    expect($html)
        ->toContain("url('".asset('images/zijpalm_background.jpg')."'); bottom: -4%;")
        ->toContain('class="relative min-h-[calc(100vh_-_4rem)] w-full p-4 lg:p-6"');
});

it('does not trim the default edge from a different uploaded background', function () {
    Storage::fake('public')->put('content/custom.jpg', 'image');
    \App\Models\Content::create(['name' => 'background', 'type' => 'file', 'filePath' => 'content/custom.jpg']);

    $html = Blade::render('<x-page-wrapper page="Background test">Test content</x-page-wrapper>');

    expect($html)->toContain("url('/storage/content/custom.jpg'); bottom: 0;");
});

it('renders success notifications as compact accessible pills', function () {
    session()->flash('success', 'Resetmail is verstuurd naar de gebruiker.');

    $html = Blade::render('<x-page-wrapper page="Success notification test">Test content</x-page-wrapper>');

    expect($html)
        ->toContain('role="status"')
        ->toContain('rounded-full bg-zinc-100')
        ->toContain('text-emerald-600')
        ->toContain('Resetmail is verstuurd naar de gebruiker.');
});

it('renders error notifications with an accessible alert role', function () {
    session()->flash('error', 'De resetmail kon niet worden verstuurd.');

    $html = Blade::render('<x-page-wrapper page="Error notification test">Test content</x-page-wrapper>');

    expect($html)
        ->toContain('role="alert"')
        ->toContain('rounded-full bg-zinc-100')
        ->toContain('text-red-700')
        ->toContain('De resetmail kon niet worden verstuurd.');
});

it('copies and seeds the bundled background image', function () {
    Storage::fake('public');

    $this->seed(ContentSeeder::class);

    Storage::disk('public')->assertExists('content/zijpalm_background.jpg');
    $this->assertDatabaseHas('contents', [
        'name' => 'background',
        'filePath' => 'content/zijpalm_background.jpg',
    ]);
});

<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

it('rejects even a normal attachment on the public suggestion form', function () {
    Mail::fake();
    $disk = Storage::fake('local');

    $this->from(route('activity.suggestion'))->post(route('activity.processSuggestion'), [
        'name' => 'Test Gebruiker',
        'email' => 'test@example.test',
        'activity_name' => 'Spelletjesmiddag',
        'description' => 'Samen spelletjes spelen.',
        'attachments' => [UploadedFile::fake()->create('bijlage.pdf', 5, 'application/pdf')],
    ])->assertRedirect(route('activity.suggestion'))
        ->assertSessionHasErrors(['attachments' => 'Verstuur je idee zonder bijlage.']);

    expect($disk->allFiles())->toBeEmpty();
    Mail::assertNothingSent();
});

it('keeps the typed suggestion when mail is unavailable', function () {
    Mail::shouldReceive('to')->once()->with('zijpalm@almere.nl', 'Zijpalm')
        ->andThrow(new RuntimeException('Internal mail error'));

    $this->post(route('activity.processSuggestion'), [
        'name' => 'Test Gebruiker',
        'email' => 'test@example.test',
        'activity_name' => 'Spelletjesmiddag',
        'description' => 'Samen spelletjes spelen.',
    ])->assertRedirect(route('activity.suggestion'))
        ->assertSessionHasInput('description', 'Samen spelletjes spelen.')
        ->assertSessionHas('error', 'We konden je idee niet versturen. Je tekst staat er nog. Probeer het nog eens.');
});

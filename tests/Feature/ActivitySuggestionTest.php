<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

it('rejects unsupported attachments before storing or mailing them', function () {
    Mail::fake();
    $disk = Storage::fake('local');

    $this->from(route('activity.suggestion'))->post(route('activity.processSuggestion'), [
        'name' => 'Test Gebruiker',
        'email' => 'test@example.test',
        'activity_name' => 'Spelletjesmiddag',
        'description' => 'Samen spelletjes spelen.',
        'attachments' => [UploadedFile::fake()->create('bijlage.pdf', 5, 'text/html')],
    ])->assertRedirect(route('activity.suggestion'))
        ->assertSessionHasErrors(['attachments.0' => 'Kies een JPG, PNG, GIF, WebP, PDF, DOC of DOCX als bijlage.']);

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
        ->assertSessionHas('error', 'We konden je idee niet versturen. Je tekst staat er nog. Kies eventuele bijlagen opnieuw en probeer het nog eens.');
});

<?php

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

it('shows a manual year field with the supported year range', function () {
    $this->actingAs($this->admin)
        ->get(route('report.create'))
        ->assertOk()
        ->assertSee('name="report-is-year"', false)
        ->assertSee('type="number"', false)
        ->assertSee('min="1901"', false)
        ->assertSee('max="'.now()->year.'"', false)
        ->assertSee('Jaar (laat leeg voor een normaal verslag)');
});

it('creates an annual report with a manually entered year and PDF', function () {
    $title = 'Jaarverslag 2010';

    $this->actingAs($this->admin)
        ->post(route('report.store'), [
            'report-title' => $title,
            'report-is-year' => '2010',
            'report-file' => UploadedFile::fake()->create('jaarverslag.pdf', 16, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('report.index'));

    $report = Report::query()->where('year', 2010)->with('content')->firstOrFail();

    expect((int) $report->year)->toBe(2010)
        ->and($report->content->title)->toBe($title);

    Storage::disk('public')->assertExists($report->content->filePath);

    $this->get(route('report.index'))
        ->assertOk()
        ->assertViewHas('years', fn ($reports) => $reports->contains('id', $report->id));
});

it('creates a normal report when no year is entered', function (string $yearInput) {
    $this->actingAs($this->admin)
        ->post(route('report.store'), [
            'report-title' => 'Normaal verslag',
            'report-is-year' => $yearInput,
            'report-file' => UploadedFile::fake()->create('verslag.pdf', 16, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('report.index'));

    $report = Report::query()
        ->whereHas('content', fn ($query) => $query->where('title', 'Normaal verslag'))
        ->firstOrFail();

    expect($report->year)->toBeNull();

    $this->get(route('report.index'))
        ->assertOk()
        ->assertViewHas('activities', fn ($reports) => $reports->contains('id', $report->id));
})->with([
    'blank input' => [''],
    'existing form placeholder' => ['-'],
]);

it('rejects a year that already has an annual report', function () {
    Report::query()->create(['year' => 2010]);

    $this->actingAs($this->admin)
        ->post(route('report.store'), [
            'report-title' => 'Nog een jaarverslag',
            'report-is-year' => '2010',
            'report-file' => UploadedFile::fake()->create('jaarverslag.pdf', 16, 'application/pdf'),
        ])
        ->assertSessionHasErrors('report-is-year');
});

it('rejects years outside the supported range', function (int $year) {
    $this->actingAs($this->admin)
        ->post(route('report.store'), [
            'report-title' => 'Ongeldig jaarverslag',
            'report-is-year' => (string) $year,
            'report-file' => UploadedFile::fake()->create('jaarverslag.pdf', 16, 'application/pdf'),
        ])
        ->assertSessionHasErrors('report-is-year');
})->with([
    'below the supported range' => [1900],
    'above the current year' => [now()->year + 1],
]);

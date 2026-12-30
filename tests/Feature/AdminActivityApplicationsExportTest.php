<?php

use App\ApplicationStatus;
use App\Models\Activity;
use App\Models\Application;
use App\Models\Payment;
use App\Models\User;
use App\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

it('downloads the participant workbook when a linked member account is missing', function () {
    $activity = Activity::factory()->create(['maxParticipants' => 10]);
    $user = User::factory()->create();
    $application = Application::factory()->create([
        'activity_id' => $activity->id,
        'user_id' => $user->id,
        'status' => ApplicationStatus::Active,
        'email' => 'participant@example.test',
        'phone' => '0612345678',
        'comment' => '=HYPERLINK("https://example.test","open")',
    ]);

    $application->setRelation('user', null);
    $activity->setRelation('applications', collect([$application]));

    $export = $activity->createApplicationsExcelFile();
    $spreadsheet = null;

    try {
        $spreadsheet = IOFactory::load($export['filePath']);
        $sheet = $spreadsheet->getSheetByName('Aanmeldingen');

        expect($export['fileName'])->toBe('aanmeldingen_' . $activity->id . '.xlsx')
            ->and($sheet->getCell('B3')->getValue())->toBe('Lid (account ontbreekt)')
            ->and($sheet->getCell('C3')->getValue())->toBe('Account niet gevonden')
            ->and($sheet->getCell('D3')->getValue())->toBe('participant@example.test')
            ->and($sheet->getCell('E3')->getValue())->toBe('0612345678')
            ->and($sheet->getCell('F3')->getValue())->toBe('=HYPERLINK("https://example.test","open")')
            ->and($sheet->getCell('F3')->getDataType())->toBe(DataType::TYPE_STRING);
    } finally {
        $spreadsheet?->disconnectWorksheets();
        if (isset($export['filePath']) && is_file($export['filePath'])) {
            unlink($export['filePath']);
        }
    }
});

it('exports registration contacts and leaves only unanswered question cells empty', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $activity = Activity::factory()->create(['maxParticipants' => 10]);
    $user = User::factory()->create(['email' => 'profile@example.test', 'phone' => '0611111111']);
    $activity->questions()->create(['type' => 'text', 'query' => 'Opmerking over eten', 'price' => 0]);
    $question = $activity->questions()->create(['type' => 'text', 'query' => 'Naam kind', 'price' => 0]);
    $application = Application::factory()->create([
        'activity_id' => $activity->id,
        'user_id' => $user->id,
        'status' => ApplicationStatus::Active,
        'email' => 'registration@example.test',
        'phone' => '0622222222',
    ]);
    $application->answers()->create(['question_id' => $question->id, 'answer' => 'Voorbeeldkind']);
    Payment::factory()->create(['application_id' => $application->id, 'status' => PaymentStatus::paid, 'price' => '12.50']);

    $response = $this->actingAs($admin)
        ->get(route('admin.activities.download', ['activity' => $activity->id]))
        ->assertOk()
        ->assertDownload('aanmeldingen_' . $activity->id . '.xlsx');

    $tempFile = $response->baseResponse->getFile()->getPathname();
    $spreadsheet = null;
    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getSheetByName('Aanmeldingen');
        expect($sheet->getCell('D3')->getValue())->toBe('registration@example.test')
            ->and($sheet->getCell('E3')->getValue())->toBe('0622222222')
            ->and($sheet->getCell('G3')->getValue())->toEqual(12.50)
            ->and($sheet->getCell('G3')->getDataType())->toBe(DataType::TYPE_NUMERIC)
            ->and($sheet->getCell('G3')->getFormattedValue())->toBe('€ 12.50')
            ->and($sheet->getCell('H2')->getValue())->toBe('Opmerking over eten')
            ->and((string) $sheet->getCell('H3')->getValue())->toBe('')
            ->and($sheet->getCell('I2')->getValue())->toBe('Naam kind')
            ->and($sheet->getCell('I3')->getValue())->toBe('Voorbeeldkind');
    } finally {
        $spreadsheet?->disconnectWorksheets();
        if (is_file($tempFile)) {
            unlink($tempFile);
        }
    }
});

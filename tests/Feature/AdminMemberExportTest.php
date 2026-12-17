<?php

use App\Models\User;
use App\UserNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

it('exports extra email addresses and saved email preferences for active members', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create([
        'email' => 'member@example.test',
        'emailSecondary' => '=extra@example.test',
        'emailTertiary' => 'other@example.test',
        'notifications' => UserNotifications::NEWSLETTER->value
            | UserNotifications::RECURRING_ACTIVITY_REMINDER->value
            | UserNotifications::REPORTS->value,
    ]);
    $departed = User::factory()->create();
    $departed->delete();

    $response = $this->actingAs($admin)->get(route('admin.users.export'))->assertDownload();
    $path = $response->baseResponse->getFile()->getPathname();

    try {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->toArray(null, false, false);

        expect(array_slice($rows[0], 9))->toBe([
            'Extra email 1',
            'Extra email 2',
            'Newsletter',
            'Activity reminder',
            'Recurring activity reminder',
            'Activity signup',
            'Reports email (historical)',
        ]);
        expect(array_column($rows, 2))->not->toContain($departed->email);

        $index = array_search($member->email, array_column($rows, 2), true);
        expect($index)->not->toBeFalse();
        expect(array_slice($rows[$index], 9))->toBe([
            '=extra@example.test', 'other@example.test', 'yes', 'no', 'yes', 'no', 'yes',
        ]);
        expect($sheet->getCell('J'.($index + 1))->getDataType())->toBe(DataType::TYPE_STRING);
    } finally {
        unlink($path);
    }
});

<?php

use App\CharityRequestStatus;
use App\Models\CharityAdmin;
use App\Models\CharityEvent;
use App\Models\CharityMember;
use App\Models\CharityRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.charity_magic_links.allowed_domains' => ['example.test']]);
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
    $this->admin = CharityAdmin::create(['employee' => 'admin@example.test']);
    $this->withSession([
        'charity_magic' => ['email' => $this->admin->employee, 'expires_at' => now()->addHour()->timestamp],
    ]);
});

it('reserves viewing, granting and revoking admin rights for superadmins', function () {
    $other = CharityAdmin::create(['employee' => 'other@example.test']);

    $this->get(route('charity.admins.index'))->assertForbidden();
    $this->post(route('charity.admins.store'), ['employee' => 'new@example.test'])->assertForbidden();
    $this->delete(route('charity.admins.destroy', $other))->assertForbidden();
    $this->assertDatabaseMissing('charity_admins', ['employee' => 'new@example.test']);
    $this->assertDatabaseHas('charity_admins', ['employee' => $other->employee]);
});

it('renames an occasion and closes its period without changing the existing amount', function () {
    $overview = route('charity.event-costs.index');
    $this->post(route('charity.events.store'), ['title' => 'Geboorte'])->assertRedirect($overview);
    $event = CharityEvent::query()->sole();
    $cost = $event->eventCosts()->create(['amount' => '20.00', 'start_date' => '2025-01-01']);

    $this->patch(route('charity.events.update', $event), ['title' => 'Dienstjubileum', 'service_milestone_months' => 150])
        ->assertRedirect($overview);
    $this->assertDatabaseHas('charity_events', ['id' => $event->id, 'title' => 'Dienstjubileum', 'service_milestone_months' => 150]);
    $this->patch(route('charity.events.update', $event), ['title' => 'Dienstjubileum', 'service_milestone_months' => 0])
        ->assertSessionHasErrors(['service_milestone_months'], null, 'event');
    $this->get($overview)->assertOk()->assertSeeText('Periode afsluiten');

    $closeUrl = route('charity.event-costs.close', $cost);
    $this->patch($closeUrl, ['closing_date' => '2026-12-01'])
        ->assertSessionHasErrors(['closing_date'], null, 'closePeriod');
    $this->patch($closeUrl, ['closing_date' => '2026-12-02'])->assertRedirect($overview);
    $this->patch($closeUrl, ['closing_date' => '2026-12-03'])
        ->assertSessionHasErrors(['closing_date'], null, 'closePeriod');
    $this->assertDatabaseHas('charity_event_costs', [
        'id' => $cost->id, 'amount' => 20, 'end_date' => '2026-12-01 23:00:00',
    ]);

    $this->post(route('charity.event-costs.store'), [
        'charity_event_id' => $event->id, 'amount' => '25.00', 'start_date' => '2026-12-02',
    ])->assertRedirect($overview)->assertSessionHasNoErrors();
});

it('adds and edits a member and can restore them without deleting history', function () {
    $index = route('charity.members.index');
    $this->get($index)->assertOk()->assertSeeText('Leden importeren');
    $this->post(route('charity.members.store'), ['full_name' => 'Nieuw lid', 'personnel_number' => '00042'])->assertRedirect($index);
    $member = CharityMember::query()->sole();

    $this->get(route('charity.members.edit', $member))->assertOk()->assertSee('Nieuw lid');
    $this->patch(route('charity.members.update', $member), [
        'full_name' => 'Gewijzigd lid', 'personnel_number' => '00042',
    ])->assertRedirect($index)->assertSessionHasNoErrors();
    $this->delete(route('charity.members.archive', $member))->assertRedirect($index);
    $this->assertSoftDeleted($member);
    $this->get($index)->assertOk()
        ->assertSeeTextInOrder(['Personeelsnummer', 'Gewijzigd lid', '00042', 'Uit dienst', 'Bewerken'])
        ->assertSee(route('charity.members.edit', $member));
    $this->post(route('charity.members.store'), ['full_name' => 'Dubbel lid', 'personnel_number' => '00042'])
        ->assertSessionHasErrors('personnel_number');
    $this->get(route('charity.members.edit', $member))->assertOk()->assertSeeText('Weer actief maken');
    $this->patch(route('charity.members.restore', $member))->assertRedirect($index);
    $this->assertDatabaseHas('charity_members', ['id' => $member->id, 'full_name' => 'Gewijzigd lid', 'deleted_at' => null]);
});

it('validates all CSV rows before adding members and does not match them by email', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $existing = CharityMember::create(['full_name' => 'Bestaand', 'email' => 'shared@example.test']);
    $header = "full_name,email,dob,years_of_service\n";
    $row = "\"Nieuw, lid\",shared@example.test,,2020-03-01\n";
    $url = route('charity.members.import');

    $this->post($url, ['members_file' => UploadedFile::fake()->createWithContent('leden.csv', $header.$row."Fout,geen-email,,\n")])
        ->assertSessionHasErrors(['members_file'], null, 'import');
    $this->assertDatabaseCount('charity_members', 1);

    $this->post($url, ['members_file' => UploadedFile::fake()->createWithContent('leden.csv', "\xEF\xBB\xBF".$header.$row)])
        ->assertRedirect(route('charity.members.index'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('charity_members', ['id' => $existing->id, 'full_name' => 'Bestaand']);
    $imported = CharityMember::query()->where('full_name', 'Nieuw, lid')->sole();
    expect($imported->years_of_service->toDateString())->toBe('2020-03-01');
    $this->assertDatabaseCount('charity_members', 2);
});

it('grants and revokes ordinary admin rights without allowing superadmin removal', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $index = route('charity.admins.index');
    $this->get($index)->assertOk()->assertSeeText('Superbeheerder');
    $url = route('charity.admins.store');
    $this->post($url, ['employee' => 'admin@outside.test'])->assertSessionHasErrors('employee');
    $this->post($url, ['employee' => 'New@example.test', 'super' => now()])->assertRedirect($index);
    $new = CharityAdmin::query()->where('employee', 'new@example.test')->sole();
    expect($new->hasSuperAccess())->toBeFalse();

    $this->delete(route('charity.admins.destroy', $this->admin))->assertForbidden();
    $this->delete(route('charity.admins.destroy', $new))->assertRedirect($index);
    $this->assertModelExists($this->admin);
    $this->assertModelMissing($new);
});

it('lets superadmins grant ordinary rights using an active member record', function () {
    $member = CharityMember::create(['full_name' => 'Testlid', 'email' => 'member@example.test', 'personnel_number' => '0042']);
    $archived = CharityMember::create(['full_name' => 'Oud lid', 'email' => 'archived@example.test']);
    $archived->delete();
    $this->admin->forceFill(['super' => now()])->save();
    $index = route('charity.admins.index');
    $store = route('charity.admins.store');

    $this->get(route('charity.admins.index', ['zoek' => '0042']))
        ->assertOk()->assertSeeText('Testlid')->assertDontSeeText('Oud lid');
    $this->post($store, ['member_id' => $archived->id])->assertSessionHasErrors('member_id');
    $this->post($store, ['member_id' => $member->id, 'super' => now()])->assertRedirect($index);
    $this->assertDatabaseHas('charity_admins', ['employee' => 'member@example.test', 'super' => null]);
    $this->post($store, ['member_id' => $member->id])->assertSessionHasErrors('member_id');
});

it('imports the HR Excel layout and refuses duplicate personnel numbers without adding partial rows', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $book = new Spreadsheet;
    $sheet = $book->getActiveSheet();
    $sheet->fromArray(['Lief & Leed'], null, 'B1');
    $sheet->fromArray(['Mdw.', 'Naam medewerk(st)er', 'Roepnaam', 'Jaar', 'Periode', 'Geboren', 'In dienst (dienstjr.)', 'Mail werk'], null, 'A4');
    $sheet->fromArray([
        null, 'Voorbeeldlid', 'Voorbeeld', 2026, 9,
        Date::PHPToExcel(new DateTimeImmutable('1985-04-12')),
        Date::PHPToExcel(new DateTimeImmutable('2010-03-01')),
        'sample@example.test',
    ], null, 'A5');
    $sheet->setCellValueExplicit('A5', '00042', DataType::TYPE_STRING);
    $book->createSheet()->setCellValue('A1', 'Geen ledenlijst');

    $url = route('charity.members.import');
    $this->post($url, ['members_file' => charityExcelUpload($book)])
        ->assertRedirect(route('charity.members.index'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('charity_members', [
        'personnel_number' => '00042', 'full_name' => 'Voorbeeldlid', 'email' => 'sample@example.test',
    ]);
    $member = CharityMember::query()->sole();
    expect($member->dob->toDateString())->toBe('1985-04-12')
        ->and($member->years_of_service->toDateString())->toBe('2010-03-01');

    $sheet->setCellValueExplicit('A5', '00043', DataType::TYPE_STRING);
    $sheet->fromArray(['00043', 'Dubbel lid'], null, 'A6');
    $this->post($url, ['members_file' => charityExcelUpload($book)])
        ->assertSessionHasErrors(['members_file'], null, 'import');
    $this->assertDatabaseCount('charity_members', 1);

    $sheet->setCellValueExplicit('A6', '00042', DataType::TYPE_STRING);
    $this->post($url, ['members_file' => charityExcelUpload($book)])
        ->assertSessionHasErrors(['members_file'], null, 'import');
    $this->assertDatabaseCount('charity_members', 1);
});

it('exports active members as text and only confirmed payments without bank details', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $member = CharityMember::create([
        'personnel_number' => '00042', 'full_name' => '=10+20', 'email' => 'member@example.test',
        'dob' => '1985-04-12', 'years_of_service' => '2010-03-01',
    ]);
    CharityMember::create(['full_name' => 'Oud lid'])->delete();

    $members = $this->get(route('charity.members.export'))->assertDownload('lief-en-leed-leden.xlsx');
    expect($members->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $memberSheet = readCharityManagementSheet($members->streamedContent());
    expect($memberSheet->getHighestRow())->toBe(2)
        ->and($memberSheet->toArray(null, true, false))->toBe([
            ['Personeelsnummer', 'Naam', 'E-mailadres', 'Datum indiensttreding', 'Geboortedatum'],
            ['00042', '=10+20', 'member@example.test', '01-03-2010', '12-04-1985'],
        ])
        ->and($memberSheet->getCell('B2')->getDataType())->toBe(DataType::TYPE_STRING);

    $event = CharityEvent::create(['title' => 'Voorbeeld']);
    $cost = $event->eventCosts()->create(['amount' => '25.75', 'start_date' => '2024-12-31 23:00:00']);
    $paid = CharityRequest::create([
        'charity_member_id' => $member->id, 'charity_event_cost_id' => $cost->id, 'requester_email' => 'paid@example.test',
    ]);
    $paid->forceFill(['status' => CharityRequestStatus::Paid, 'paid_at' => now()])->save();
    CharityRequest::create([
        'charity_member_id' => $member->id, 'charity_event_cost_id' => $cost->id, 'requester_email' => 'pending@example.test',
        'account_name' => 'Private', 'iban' => 'NL91ABNA0417164300',
    ]);
    $member->delete();

    $report = $this->get(route('charity.requests.payment-report'))->assertDownload('lief-en-leed-betaald.xlsx');
    $payments = readCharityManagementSheet($report->streamedContent());
    expect($payments->toArray(null, true, false))->toBe([
        ['Aanvraagnummer', 'Gelegenheid', 'Betaaldatum', 'Bedrag (EUR)', 'Aanvrager', 'Ontvanger', 'Ingangsdatum vergoeding', 'Aangevraagd op', 'Laatst gewijzigd op'],
        [$paid->id, 'Voorbeeld', '01-12-2026', 25.75, 'paid@example.test', '=10+20', '01-01-2025', '01-12-2026', '01-12-2026'],
    ]);
});

it('imports members from the Excel export without changing existing members', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $member = CharityMember::create([
        'personnel_number' => '00042', 'full_name' => 'Voorbeeldlid', 'email' => 'member@example.test',
        'dob' => '1985-04-12', 'years_of_service' => '2010-03-01',
    ]);
    $export = $this->get(route('charity.members.export'))->assertDownload('lief-en-leed-leden.xlsx');
    $workbook = readCharityManagementSheet($export->streamedContent())->getParent();
    $url = route('charity.members.import');
    $this->post($url, ['members_file' => charityExcelUpload($workbook)])
        ->assertSessionHasErrors(['members_file'], null, 'import');

    $member->forceDelete();
    $this->post($url, ['members_file' => charityExcelUpload($workbook)])
        ->assertRedirect(route('charity.members.index'))->assertSessionHasNoErrors();
    $restored = CharityMember::query()->sole();
    expect($restored->personnel_number)->toBe('00042')
        ->and($restored->dob->toDateString())->toBe('1985-04-12')
        ->and($restored->years_of_service->toDateString())->toBe('2010-03-01');
});

it('filters paid exports by inclusive Dutch dates even when the clock changes', function () {
    $this->admin->forceFill(['super' => now()])->save();
    $member = CharityMember::create(['full_name' => 'Voorbeeldlid']);
    $cost = CharityEvent::create(['title' => 'Voorbeeld'])
        ->eventCosts()->create(['amount' => '25.75', 'start_date' => '2025-01-01']);
    $ids = [];

    foreach (['2026-03-28 22:59:59', '2026-03-28 23:00:00', '2026-03-29 21:59:59', '2026-03-29 22:00:00'] as $paidAt) {
        $payment = CharityRequest::create([
            'charity_member_id' => $member->id, 'charity_event_cost_id' => $cost->id, 'requester_email' => 'paid@example.test',
        ]);
        $payment->forceFill(['status' => CharityRequestStatus::Paid, 'paid_at' => $paidAt])->save();
        $ids[] = $payment->id;
    }

    $response = $this->get(route('charity.requests.payment-report', [
        'paid_from' => '2026-03-29', 'paid_through' => '2026-03-29',
    ]))->assertDownload('lief-en-leed-betaald.xlsx');
    $payments = readCharityManagementSheet($response->streamedContent());
    expect($payments->rangeToArray('A2:C3', null, true, false))->toBe([
        [$ids[1], 'Voorbeeld', '29-03-2026'],
        [$ids[2], 'Voorbeeld', '29-03-2026'],
    ])->and($payments->getHighestDataRow())->toBe(3);

    $this->get(route('charity.requests.payment-report', [
        'paid_from' => '2026-03-30', 'paid_through' => '2026-03-29',
    ]))->assertSessionHasErrors('paid_through');
});

function readCharityManagementSheet(string $content): Worksheet
{
    $path = tempnam(sys_get_temp_dir(), 'charity-report-');
    try {
        file_put_contents($path, $content);

        return (new Xlsx)->load($path)->getActiveSheet();
    } finally {
        unlink($path);
    }
}

function charityExcelUpload(Spreadsheet $book): UploadedFile
{
    ob_start();
    try {
        (new XlsxWriter($book))->save('php://output');

        return UploadedFile::fake()->createWithContent('leden.xlsx', ob_get_contents());
    } finally {
        ob_end_clean();
    }
}

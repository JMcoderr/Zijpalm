<?php

namespace App\Http\Controllers;

use App\CharityRequestStatus;
use App\Models\CharityMember;
use App\Models\CharityRequest;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CharityExportController extends Controller
{
    public function members(): StreamedResponse
    {
        $members = CharityMember::query()->select(['id', 'personnel_number', 'full_name', 'name', 'email', 'years_of_service', 'dob'])->lazyById();

        return $this->download('lief-en-leed-leden.xlsx', ['Personeelsnummer', 'Naam', 'E-mailadres', 'Datum indiensttreding', 'Geboortedatum'], (static function () use ($members): iterable {
            foreach ($members as $member) {
                yield [
                    $member->personnel_number,
                    $member->full_name ?: $member->name,
                    $member->email,
                    $member->years_of_service?->format('d-m-Y'),
                    $member->dob?->format('d-m-Y'),
                ];
            }
        })());
    }

    public function payments(): StreamedResponse
    {
        $requests = CharityRequest::query()
            ->where('status', CharityRequestStatus::Paid->value)
            ->with(['eventCost:id,charity_event_id,amount', 'eventCost.event:id,title'])
            ->select(['id', 'charity_event_cost_id', 'paid_at'])
            ->lazyById();

        return $this->download('lief-en-leed-betaald.xlsx', ['Aanvraagnummer', 'Gelegenheid', 'Betaaldatum', 'Bedrag (EUR)'], (static function () use ($requests): iterable {
            foreach ($requests as $request) {
                yield [
                    $request->id,
                    $request->eventCost->event->title,
                    $request->paid_at?->setTimezone('Europe/Amsterdam')->format('d-m-Y'),
                    (float) $request->eventCost->amount,
                ];
            }
        })());
    }

    private function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($headings, $rows): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->fromArray($headings);

            $row = 2;
            foreach ($rows as $values) {
                foreach ($values as $index => $value) {
                    // Treat names and other free text as text, never as spreadsheet formulas.
                    $sheet->setCellValueExplicit(
                        [$index + 1, $row],
                        $value ?? '',
                        is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING,
                    );
                }
                $row++;
            }

            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Cache-Control' => 'no-store, private',
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

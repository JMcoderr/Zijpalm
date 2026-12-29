<?php

namespace App\Http\Controllers;

use App\CharityRequestStatus;
use App\Models\CharityMember;
use App\Models\CharityRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CharityExportController extends Controller
{
    private const PAYMENT_TIMEZONE = 'Europe/Amsterdam';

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

    public function payments(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'paid_from' => ['nullable', 'date_format:Y-m-d'],
            'paid_through' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('paid_from'), 'after_or_equal:paid_from')],
        ], [
            'paid_from.date_format' => 'Vul een geldige begindatum in.',
            'paid_through.date_format' => 'Vul een geldige einddatum in.',
            'paid_through.after_or_equal' => 'De einddatum mag niet voor de begindatum liggen.',
        ]);

        $query = CharityRequest::query()
            ->where('status', CharityRequestStatus::Paid->value)
            ->with([
                'eventCost:id,charity_event_id,amount,start_date',
                'eventCost.event:id,title',
                'member' => fn ($query) => $query->withTrashed()->select(['id', 'full_name', 'name']),
            ])
            ->select(['id', 'charity_member_id', 'charity_event_cost_id', 'requester_email', 'paid_at', 'created_at', 'updated_at']);

        if (isset($filters['paid_from'])) {
            $query->where('paid_at', '>=', Carbon::parse($filters['paid_from'], self::PAYMENT_TIMEZONE)->utc());
        }

        if (isset($filters['paid_through'])) {
            $query->where('paid_at', '<', Carbon::parse($filters['paid_through'], self::PAYMENT_TIMEZONE)->addDay()->utc());
        }

        $requests = $query->lazyById();

        return $this->download('lief-en-leed-betaald.xlsx', [
            'Aanvraagnummer', 'Gelegenheid', 'Betaaldatum', 'Bedrag (EUR)',
            'Aanvrager', 'Ontvanger', 'Ingangsdatum vergoeding', 'Aangevraagd op', 'Laatst gewijzigd op',
        ], (static function () use ($requests): iterable {
            foreach ($requests as $request) {
                yield [
                    $request->id,
                    $request->eventCost->event->title,
                    $request->paid_at?->setTimezone(self::PAYMENT_TIMEZONE)->format('d-m-Y'),
                    (float) $request->eventCost->amount,
                    $request->requester_email,
                    $request->member?->full_name ?: $request->member?->name,
                    $request->eventCost->start_date?->setTimezone(self::PAYMENT_TIMEZONE)->format('d-m-Y'),
                    $request->created_at?->setTimezone(self::PAYMENT_TIMEZONE)->format('d-m-Y'),
                    $request->updated_at?->setTimezone(self::PAYMENT_TIMEZONE)->format('d-m-Y'),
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

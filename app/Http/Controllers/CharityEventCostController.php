<?php

namespace App\Http\Controllers;

use App\Models\CharityEvent;
use App\Models\CharityEventCost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CharityEventCostController extends Controller
{
    private const TIMEZONE = 'Europe/Amsterdam';

    public function index(): View
    {
        $eventCosts = CharityEventCost::query()
            ->with('event:id,title')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('charity.event-costs.index', [
            'eventCosts' => $eventCosts,
            'events' => CharityEvent::query()->orderBy('title')->get(['id', 'title', 'service_milestone_months']),
            'timezone' => self::TIMEZONE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = now(self::TIMEZONE)->toDateString();
        $data = $request->validate([
            'charity_event_id' => ['bail', 'required', 'integer', 'exists:charity_events,id'],
            'amount' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999999.99'],
            'start_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'end_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'after:start_date'],
        ], [
            'charity_event_id.required' => 'Kies een gelegenheid.',
            'charity_event_id.exists' => 'Kies een bestaande gelegenheid.',
            'amount.decimal' => 'Gebruik maximaal twee decimalen voor het bedrag.',
            'amount.min' => 'Vul een bedrag groter dan nul in.',
            'start_date.after_or_equal' => 'Kies vandaag of een datum in de toekomst.',
            'end_date.after' => 'De einddatum moet na de ingangsdatum liggen.',
        ]);

        $startsAt = Carbon::parse($data['start_date'], self::TIMEZONE)->startOfDay()->utc();
        $endDate = $data['end_date'] ?? null;
        $endsAt = $endDate === null ? null : Carbon::parse($endDate, self::TIMEZONE)->startOfDay()->utc();

        DB::transaction(function () use ($data, $startsAt, $endsAt): void {
            // Lock the event so concurrent additions cannot reserve the same period.
            $event = CharityEvent::query()->lockForUpdate()->findOrFail($data['charity_event_id']);
            $overlap = $event->eventCosts()->where(function ($query) use ($startsAt) {
                $query->whereNull('end_date')->orWhere('end_date', '>', $startsAt);
            });

            if ($endsAt !== null) {
                $overlap->where('start_date', '<', $endsAt);
            }

            if ($overlap->exists()) {
                throw ValidationException::withMessages([
                    'start_date' => 'Deze periode overlapt met een bestaand bedrag voor deze gelegenheid.',
                ]);
            }

            $event->eventCosts()->create([
                'amount' => $data['amount'],
                'start_date' => $startsAt,
                'end_date' => $endsAt,
            ]);
        });

        return redirect()->route('charity.event-costs.index')->with('status', 'Het bedrag is toegevoegd.');
    }

    public function close(Request $request, CharityEventCost $charityEventCost): RedirectResponse
    {
        $tomorrow = now(self::TIMEZONE)->addDay()->toDateString();
        $data = $request->validateWithBag('closePeriod', [
            'closing_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$tomorrow],
        ], [
            'closing_date.after_or_equal' => 'Kies morgen of een latere datum.',
        ]);

        $endsAt = Carbon::parse($data['closing_date'], self::TIMEZONE)->startOfDay()->utc();

        DB::transaction(function () use ($charityEventCost, $endsAt): void {
            // Use the same event lock as amount entry so the periods stay consistent.
            $event = CharityEvent::query()->lockForUpdate()->findOrFail($charityEventCost->charity_event_id);
            $cost = $event->eventCosts()->findOrFail($charityEventCost->id);

            if ($cost->end_date !== null || $endsAt->lessThanOrEqualTo($cost->start_date)) {
                throw ValidationException::withMessages([
                    'closing_date' => 'Alleen een open periode kan worden afgesloten, na de ingangsdatum.',
                ])->errorBag('closePeriod');
            }

            $cost->update(['end_date' => $endsAt]);
        });

        return redirect()->route('charity.event-costs.index')->with('status', 'De einddatum is ingesteld. Je kunt op die datum een nieuw bedrag laten ingaan.');
    }
}

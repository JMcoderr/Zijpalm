<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\PaymentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Mollie\Laravel\Facades\Mollie;

class TournamentParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $tournaments = Tournament::query()
            ->withCount([
                'teams',
                'participants as participants_count' => fn ($query) => $query->where('is_paid', true),
                'matches',
            ])
            ->orderBy('starts_at')
            ->orderBy('name')
            ->get();

        $joinedParticipants = $request->user()
            ?->tournamentParticipations()
            ->get(['id', 'tournament_id', 'display_name', 'is_paid'])
            ->keyBy('tournament_id') ?? collect();

        return view('football-pool.index', [
            'tournaments' => $tournaments,
            'joinedParticipants' => $joinedParticipants,
        ]);
    }

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        $participant = $request->user()
            ->tournamentParticipations()
            ->where('tournament_id', $tournament->id)
            ->first();

        if ($participant?->is_paid) {
            return redirect()
                ->route('football-pool.index')
                ->with('error', 'Je bent al aangemeld voor dit toernooi.');
        }

        $displayName = $this->validatedDisplayName($request, $tournament, $participant);
        $entryFee = (float) ($tournament->entry_fee ?? 0);

        $participant ??= $request->user()->tournamentParticipations()->firstOrCreate(
            ['tournament_id' => $tournament->id],
            [
                'display_name' => $displayName,
                'is_paid' => $entryFee <= 0,
            ],
        );

        $participant->update([
            'display_name' => $displayName,
            'is_paid' => $entryFee <= 0,
        ]);

        if ($entryFee <= 0) {
            return redirect()
                ->route('football-pool.index')
                ->with('success', 'Je bent aangemeld voor het toernooi.');
        }

        $pendingPayment = $participant->payments()
            ->whereIn('status', [PaymentStatus::open, PaymentStatus::pending, PaymentStatus::authorized])
            ->latest('created_at')
            ->first();

        if ($pendingPayment) {
            $molliePayment = Mollie::api()->payments->get($pendingPayment->mollieId);

            if (($molliePayment->status ?? null) === PaymentStatus::paid->value) {
                return redirect()
                    ->route('football-pool.index')
                    ->with('success', 'Je betaling is ontvangen. Je deelname wordt bevestigd zodra de betaling is verwerkt.');
            }

            $checkoutUrl = $molliePayment->_links->checkout->href ?? null;
            if (is_string($checkoutUrl) && $checkoutUrl !== '') {
                return redirect($checkoutUrl, 303);
            }
        }

        $payment = Payment::generatePayment(
            $entryFee,
            "Inschrijving voor voetbalpoule '{$tournament->name}'",
            metadata: ['tournament_id' => $tournament->id, 'participant_id' => $participant->id],
            tournamentParticipantId: $participant->id,
        );

        $checkoutUrl = Mollie::api()->payments->get($payment->mollieId)->_links->checkout->href;

        return redirect($checkoutUrl, 303);
    }

    public function updateDisplayName(Request $request, Tournament $tournament): RedirectResponse
    {
        $participant = $request->user()
            ->tournamentParticipations()
            ->where('tournament_id', $tournament->id)
            ->firstOrFail();
        $displayName = $this->validatedDisplayName($request, $tournament, $participant);

        $participant->update([
            'display_name' => $displayName,
        ]);

        return redirect()
            ->route('football-pool.index')
            ->with('success', 'Je naam op de ranglijst is opgeslagen.');
    }

    private function validatedDisplayName(
        Request $request,
        Tournament $tournament,
        ?TournamentParticipant $participant = null,
    ): string {
        $displayNameField = 'display_name_'.$tournament->id;
        $uniqueRule = Rule::unique('tournament_participants', 'display_name')
            ->where(fn ($query) => $query->where('tournament_id', $tournament->id));

        if ($participant !== null) {
            $uniqueRule->ignore($participant->id);
        }

        $validated = $request->validate([
            $displayNameField => [
                'required',
                'string',
                'max:100',
                $uniqueRule,
            ],
        ], [
            $displayNameField.'.required' => 'Vul een naam in voor de ranglijst.',
            $displayNameField.'.max' => 'De naam op de ranglijst mag maximaal 100 tekens bevatten.',
            $displayNameField.'.unique' => 'Deze naam wordt al gebruikt in dit toernooi.',
        ]);

        return $validated[$displayNameField];
    }
}

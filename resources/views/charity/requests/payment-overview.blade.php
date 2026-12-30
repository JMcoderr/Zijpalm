<x-layouts.charity :title="__('Betaaloverzicht')" :description="__('Goedgekeurde aanvragen die klaarstaan voor verdere verwerking.')">
    <div class="space-y-6">
        @if (session('status'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</p>
        @endif

        <section class="space-y-2 rounded-lg bg-zinc-50 p-4" aria-labelledby="sepa-uitleg">
            <h2 id="sepa-uitleg" class="font-semibold">Wat doe ik met het SEPA-bestand?</h2>
            <p class="text-sm text-zinc-700">Het SEPA-bestand (.xml) is een betaalbestand voor de bank. Alleen downloaden betaalt niemand.</p>
            <ol class="list-decimal space-y-1 pl-5 text-sm text-zinc-700">
                <li>Vul hieronder de gegevens van de betaalrekening en de gewenste betaaldatum in. Sla ze op.</li>
                <li>Download het betaalbestand en upload het in de bankomgeving. Controleer en keur de betalingen daar goed.</li>
                <li>Heeft de bank de betalingen uitgevoerd? Klik dan pas hier op <strong>Bankbetaling bevestigen</strong>.</li>
            </ol>
            <p class="text-sm text-zinc-700">Na het downloaden staat de aanvraag op Geëxporteerd. Na je bevestiging staat die op Betaald en verwijdert Zijpalm het bestand en de bankgegevens bij de aanvraag.</p>
        </section>

        @error('export')
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror
        @error('payment')
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror

        @if ($hasPaymentDebtorDetails)
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-900" role="status">
                De betalergegevens zijn tijdelijk voor deze sessie opgeslagen.
            </p>
        @elseif ($hasInvalidPaymentDebtorDetails)
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="status">
                De opgeslagen betalergegevens zijn niet meer geldig. Vul ze opnieuw in en sla ze op voordat je een SEPA-bestand downloadt.
            </p>
        @endif

        <form method="post" action="{{ route('charity.requests.payment-details') }}" class="space-y-4 rounded-lg border border-zinc-200 p-4">
            @csrf
            <div>
                <h2 class="font-semibold text-zinc-900">Voorbereiding SEPA-export</h2>
                <p class="mt-1 text-sm text-zinc-700">
                    Vul de naam van de rekeninghouder, het IBAN en de gewenste betaaldatum in. De bank kan de betaaldatum aanpassen, bijvoorbeeld op een feestdag.
                    Na het opslaan kun je voor de goedgekeurde aanvragen één betaalbestand downloaden.
                </p>
            </div>

            <div>
                <label for="debtor_name" class="mb-1 block text-sm font-medium text-zinc-700">Naam rekeninghouder</label>
                <input
                    id="debtor_name"
                    name="debtor_name"
                    type="text"
                    maxlength="{{ $maxSepaPartyNameLength }}"
                    autocomplete="organization"
                    required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2"
                >
                @error('debtor_name')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="debtor_iban" class="mb-1 block text-sm font-medium text-zinc-700">IBAN betaler</label>
                <input
                    id="debtor_iban"
                    name="debtor_iban"
                    type="text"
                    autocomplete="off"
                    autocapitalize="characters"
                    required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2"
                >
                @error('debtor_iban')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="execution_date" class="mb-1 block text-sm font-medium text-zinc-700">Gewenste uitvoeringsdatum</label>
                <input
                    id="execution_date"
                    name="execution_date"
                    type="date"
                    value="{{ old('execution_date') }}"
                    min="{{ now()->toDateString() }}"
                    required
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2"
                >
                @error('execution_date')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700"
            >
                Gegevens tijdelijk opslaan
            </button>
        </form>

        <section class="space-y-2 rounded-lg bg-zinc-50 p-4" aria-labelledby="payment-summary-title">
            <h2 id="payment-summary-title" class="font-semibold text-zinc-900">Samenvatting voor export</h2>
            <p class="text-sm text-zinc-700">
                Aantal goedgekeurd: {{ $acceptedRequestCount }}
            </p>
            <p class="text-sm text-zinc-700">
                Ontvangergegevens en bedrag geldig: {{ $requestsWithValidRecipientAndAmountCount }}
            </p>
            <p class="text-sm text-zinc-700">
                Ontvangergegevens of bedrag onvolledig of ongeldig: {{ $requestsWithIncompletePaymentDetailsCount }}
            </p>
            <p class="text-sm text-zinc-700">
                Totaal van complete betalingen: &euro; {{ $paymentReadyTotal }}
            </p>
            @if ($requestsWithIncompletePaymentDetailsCount > 0)
                <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                    Controleer of de rekeningnaam is ingevuld en maximaal {{ $maxSepaPartyNameLength }} tekens heeft, het IBAN geldig is en het bedrag hoger is dan nul.
                </p>
            @endif
            <p class="text-sm text-zinc-600">
                Een export bevat alle goedgekeurde aanvragen. Als er één aanvraag onvolledig is, moet die eerst worden opgelost voordat de batch gemaakt kan worden.
            </p>
        </section>

        @if ($acceptedRequestCount > 0)
            <form method="post" action="{{ route('charity.requests.payment-export') }}">
                @csrf
                @if (! $hasPaymentDebtorDetails && ! $hasInvalidPaymentDebtorDetails)
                    <p class="mb-2 text-sm text-zinc-700">Sla eerst de betalergegevens en de uitvoeringsdatum op om de download vrij te geven.</p>
                @endif
                <button
                    type="submit"
                    @disabled(! $hasPaymentDebtorDetails || $requestsWithIncompletePaymentDetailsCount > 0)
                    class="inline-flex w-full items-center justify-center rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 disabled:cursor-not-allowed disabled:bg-zinc-400"
                >
                    Download betaalbestand (SEPA)
                </button>
            </form>
        @else
            <p class="text-sm text-zinc-700">Er staan geen goedgekeurde aanvragen klaar voor een nieuwe SEPA-export.</p>
        @endif

        <section class="space-y-3 rounded-lg border border-zinc-200 p-4" aria-labelledby="payment-batches-title">
            <h2 id="payment-batches-title" class="font-semibold text-zinc-900">Recente betaalbatches</h2>
            @if ($paymentBatches->isEmpty())
                <p class="text-sm text-zinc-700">Er zijn nog geen betaalbatches gemaakt.</p>
            @else
                @foreach ($paymentBatches as $batch)
                    <article class="flex flex-col gap-2 border-t border-zinc-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-sm text-zinc-700">
                            <p>Batch #{{ $batch->id }} - {{ $batch->transaction_count }} betalingen</p>
                            <p>Uitvoerdatum: {{ $batch->execution_date->format('d-m-Y') }} - Totaal: &euro; {{ number_format($batch->total_amount_cents / 100, 2, ',', '.') }}</p>
                            <p>Gemaakt: {{ $batch->exported_at->format('d-m-Y H:i') }} - Status:
                                @if ($batch->status === 'exported')
                                    Geëxporteerd
                                @elseif ($batch->status === 'paid')
                                    Betaald
                                @else
                                    {{ $batch->status }}
                                @endif
                            </p>
                            @if ($batch->paid_at)
                                <p>Betaling bevestigd: {{ $batch->paid_at->format('d-m-Y H:i') }}</p>
                                <p>De bankgegevens en het XML-bestand zijn na de bevestiging verwijderd.</p>
                            @endif
                        </div>
                        @if ($batch->status === 'exported')
                            <div class="flex flex-col gap-2 sm:items-end">
                                <a
                                    href="{{ route('charity.requests.payment-batches.download', $batch) }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-900 hover:bg-zinc-50"
                                >
                                    XML opnieuw downloaden
                                </a>
                                <form
                                    method="post"
                                    action="{{ route('charity.requests.payment-batches.confirm', $batch) }}"
                                    onsubmit="return confirm('Bevestig alleen als de bank de betaling heeft verwerkt. Daarna worden de bankgegevens en het XML-bestand uit de applicatie verwijderd.')"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg bg-zinc-900 px-3 py-2 text-sm font-medium text-white hover:bg-zinc-700"
                                    >
                                        Bankbetaling bevestigen
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            @endif
        </section>

        @if ($requests->count() === 0)
            <p class="rounded-lg bg-zinc-50 p-3 text-sm text-zinc-700" role="status">
                Er staan geen goedgekeurde aanvragen klaar.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($requests as $charityRequest)
                    <article class="space-y-2 rounded-lg border border-zinc-200 p-4">
                        <h2 class="font-semibold text-zinc-900">
                            Aanvraag #{{ $charityRequest->id }} - {{ $charityRequest->eventCost->event->title }}
                        </h2>
                        @if ($charityRequest->payment_details_complete)
                            <p class="rounded-lg bg-green-50 p-2 text-sm text-green-900" role="status">
                                Gegevens compleet; meegenomen in het totaal.
                            </p>
                        @else
                            <p class="rounded-lg bg-amber-50 p-2 text-sm text-amber-900" role="alert">
                                Gegevens onvolledig; niet meegenomen in het totaal.
                            </p>
                        @endif
                        <p class="text-sm text-zinc-700">
                            Lid: {{ $charityRequest->member?->full_name ?: $charityRequest->member?->name ?: 'Onbekend lid' }}
                            (ID {{ $charityRequest->charity_member_id }})
                        </p>
                        <p class="text-sm text-zinc-700">
                            Bedrag: &euro; {{ number_format((float) $charityRequest->eventCost->amount, 2, ',', '.') }}
                        </p>
                        <p class="text-sm text-zinc-700">
                            Rekeninghouder: {{ $charityRequest->account_name ?: 'Niet ingevuld' }}
                        </p>
                        <p class="break-all font-mono text-sm text-zinc-700">
                            IBAN: {{ $charityRequest->iban ?: 'Niet ingevuld' }}
                        </p>
                    </article>
                @endforeach
            </div>

            {{ $requests->links() }}
        @endif

        <form method="get" action="{{ route('charity.requests.payment-report') }}" class="space-y-4 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold text-zinc-900">Betaalde aanvragen exporteren</h2>
            <p class="text-sm text-zinc-700">Filter op betaaldatum. Laat beide datums leeg om alles te exporteren.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <flux:input type="date" name="paid_from" label="Betaald vanaf" :value="old('paid_from')" />
                <flux:input type="date" name="paid_through" label="Betaald tot en met" :value="old('paid_through')" />
            </div>
            <flux:button type="submit" class="w-full">Download Excel</flux:button>
        </form>
    </div>
</x-layouts.charity>

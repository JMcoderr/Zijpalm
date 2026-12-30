<x-layouts.charity :title="__('Aanvragen beoordelen')" :description="__('Bekijk en zoek aanvragen per status. Aanvragen in behandeling kun je goedkeuren of afwijzen.')">
    <div class="space-y-6">
        @if (session('status'))
            <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                {{ session('status') }}
            </p>
        @endif

        @error('status')
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror
        @error('notification')
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="alert">{{ $message }}</p>
        @enderror
        @error('reason')
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p>
        @enderror

        <nav class="flex flex-wrap justify-center gap-2" aria-label="Status van aanvragen">
            @foreach ($statuses as $value => $label)
                <a href="{{ route('charity.requests.review', array_filter(['status' => $value, 'zoek' => $search, 'gelegenheid' => $eventId], fn ($value) => $value !== null && $value !== '')) }}"
                    @if ($status === $value) aria-current="page" @endif
                    @class(['rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium hover:bg-zinc-200', 'bg-zinc-200' => $status === $value])>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('charity.requests.review') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <flux:input name="zoek" label="Aanvraagnummer of e-mailadres" :value="$search" maxlength="255" />
                <flux:select name="gelegenheid" label="Gelegenheid">
                    <option value="">Alle gelegenheden</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->title }}</option>
                    @endforeach
                </flux:select>
                <flux:button type="submit">Zoeken</flux:button>
                @if ($search !== '' || $eventId !== null)
                    <flux:button :href="route('charity.requests.review', ['status' => $status])">Wis filters</flux:button>
                @endif
            </form>

            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('charity.requests.payment-overview')">SEPA voorbereiden</flux:button>
                <flux:button :href="route('charity.requests.payment-report')" variant="primary">Excel met betaalde aanvragen</flux:button>
            </div>
        </div>

        @if ($requests->isEmpty())
            <p class="rounded-lg bg-zinc-50 p-3 text-sm text-zinc-700" role="status">
                Geen aanvragen gevonden bij deze status of zoekopdracht.
            </p>
        @else
            <div class="overflow-x-auto rounded-lg border border-zinc-200" tabindex="0" role="region" aria-label="Tabel met aanvragen">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50">
                        <tr>
                            <th scope="col" class="px-3 py-2">Aanvraag</th>
                            <th scope="col" class="px-3 py-2">Aanvrager</th>
                            <th scope="col" class="px-3 py-2">Ontvanger</th>
                            <th scope="col" class="px-3 py-2">Gelegenheid</th>
                            <th scope="col" class="px-3 py-2">Bedrag</th>
                            <th scope="col" class="px-3 py-2">Status</th>
                            <th scope="col" class="px-3 py-2">Aangevraagd op</th>
                            <th scope="col" class="px-3 py-2">Uitbetaald op</th>
                            @if ($status === \App\CharityRequestStatus::Pending->value)
                                <th scope="col" class="px-3 py-2">Acties</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($requests as $charityRequest)
                            <tr class="align-top hover:bg-zinc-50">
                                <th scope="row" class="whitespace-nowrap px-3 py-2 font-semibold">
                                    <span class="sr-only">Aanvraag #</span>{{ $charityRequest->id }}
                                </th>
                                <td class="px-3 py-2">{{ $charityRequest->requester_email }}</td>
                                <td class="min-w-32 px-3 py-2">
                                    {{ $charityRequest->member?->full_name ?: $charityRequest->member?->name ?: 'Onbekend lid' }}
                                </td>
                                <td class="px-3 py-2">{{ $charityRequest->eventCost->event->title }}</td>
                                <td class="whitespace-nowrap px-3 py-2">&euro; {{ number_format((float) $charityRequest->eventCost->amount, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-3 py-2">{{ $statuses[$charityRequest->status->value] }}</td>
                                <td class="whitespace-nowrap px-3 py-2">{{ $charityRequest->created_at->timezone('Europe/Amsterdam')->format('d-m-Y') }}</td>
                                <td class="whitespace-nowrap px-3 py-2">{{ $charityRequest->paid_at?->timezone('Europe/Amsterdam')->format('d-m-Y') ?? '–' }}</td>
                                @if ($charityRequest->status === \App\CharityRequestStatus::Pending)
                                <td class="min-w-48 space-y-2 px-3 py-2">
                                    <form method="POST" action="{{ route('charity.requests.review.update', $charityRequest) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="accepted">
                                        <flux:button type="submit" variant="primary" size="sm">Goedkeuren</flux:button>
                                    </form>

                                    <details>
                                        <summary class="cursor-pointer font-medium text-red-700">Afwijzen</summary>
                                        <form method="POST" action="{{ route('charity.requests.review.update', $charityRequest) }}" class="space-y-2 pt-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <flux:textarea name="reason" label="Reden (optioneel)" rows="2" maxlength="1000" />
                                            <flux:button type="submit" variant="danger" size="sm">Bevestig afwijzing</flux:button>
                                        </form>
                                    </details>
                                </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $requests->links() }}
        @endif

    </div>
</x-layouts.charity>

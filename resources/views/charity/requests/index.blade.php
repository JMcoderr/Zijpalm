<x-layouts.charity :title="__('Aanvragen beoordelen')" :description="__('Bekijk de open aanvragen en neem een besluit.')">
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

        @if ($requests->count() === 0)
            <p class="rounded-lg bg-zinc-50 p-3 text-sm text-zinc-700" role="status">
                Er staan geen aanvragen open.
            </p>
        @else
            <div class="overflow-x-auto rounded-lg border border-zinc-200" tabindex="0" role="region" aria-label="Tabel met open aanvragen">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50">
                        <tr>
                            <th scope="col" class="px-3 py-2">Aanvraag</th>
                            <th scope="col" class="px-3 py-2">Aanvrager</th>
                            <th scope="col" class="px-3 py-2">Ontvanger</th>
                            <th scope="col" class="px-3 py-2">Bedrag</th>
                            <th scope="col" class="px-3 py-2">Aangevraagd op</th>
                            <th scope="col" class="px-3 py-2">Acties</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($requests as $charityRequest)
                            <tr class="align-top hover:bg-zinc-50">
                                <th scope="row" class="min-w-32 px-3 py-3 font-semibold">
                                    <span class="block">Aanvraag #{{ $charityRequest->id }}</span>
                                    <span class="font-normal text-zinc-600">{{ $charityRequest->eventCost->event->title }}</span>
                                </th>
                                <td class="px-3 py-3">{{ $charityRequest->requester_email }}</td>
                                <td class="min-w-32 px-3 py-3">
                                    {{ $charityRequest->member?->full_name ?: $charityRequest->member?->name ?: 'Onbekend lid' }}
                                    <span class="block text-zinc-600">ID {{ $charityRequest->charity_member_id }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">&euro; {{ number_format((float) $charityRequest->eventCost->amount, 2, ',', '.') }}</td>
                                <td class="px-3 py-3">{{ $charityRequest->created_at->format('d-m-Y H:i') }}</td>
                                <td class="min-w-48 space-y-2 px-3 py-3">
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
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $requests->links() }}
        @endif

    </div>
</x-layouts.charity>

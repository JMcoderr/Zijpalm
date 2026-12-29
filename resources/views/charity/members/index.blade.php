<x-layouts.charity :title="__('Lief & Leed-leden')" :description="__('Beheer de leden voor wie een aanvraag kan worden gedaan.')">
    <div class="space-y-6">
        <x-auth-session-status :status="session('status')" />

        <div class="grid items-start gap-3 sm:grid-cols-[1fr_1fr_auto]">
            <details class="rounded-lg border border-zinc-200 p-3" @if ($errors->getBag('default')->any()) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">Lid toevoegen</summary>
                <form method="POST" action="{{ route('charity.members.store') }}" class="space-y-3 pt-3">
                    @csrf
                    @include('charity.members.fields')
                    <flux:button type="submit" variant="primary">Lid toevoegen</flux:button>
                </form>
            </details>

            <details class="rounded-lg border border-zinc-200 p-3" @if ($errors->getBag('import')->any()) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">Leden importeren</summary>
                <form method="POST" action="{{ route('charity.members.import') }}" enctype="multipart/form-data" class="space-y-3 pt-3">
                    @csrf
                    <p class="text-sm text-zinc-600">Gebruik het HR-bestand (.xlsx) of de ledenexport als sjabloon. Laat de kolomkoppen staan en vul voor elk nieuw lid een uniek personeelsnummer in. Verwijder bestaande leden uit het importbestand; ze worden niet overschreven.</p>
                    <p class="break-words text-sm text-zinc-600">Een UTF-8-CSV met komma's en de kolommen <code>full_name,email,dob,years_of_service</code> blijft mogelijk. Gebruik JJJJ-MM-DD voor CSV-datums. Importeer een lijst niet opnieuw.</p>
                    <flux:input name="members_file" label="Excel- of CSV-bestand" type="file" accept=".xlsx,.csv" required />
                    @error('members_file', 'import')
                        <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                    <flux:button type="submit" variant="primary">Nieuwe leden importeren</flux:button>
                </form>
            </details>

            <flux:button icon="arrow-down-tray" :href="route('charity.members.export')">Actieve leden exporteren</flux:button>
        </div>

        @if ($members->isNotEmpty())
            <div class="overflow-x-auto rounded-lg border border-zinc-200" tabindex="0" role="region" aria-label="Ledentabel">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Lief &amp; Leed-leden</caption>
                    <thead class="bg-zinc-50">
                        <tr>
                            <th scope="col" class="px-3 py-2">Naam</th>
                            <th scope="col" class="px-3 py-2">Personeelsnummer</th>
                            <th scope="col" class="px-3 py-2">Status</th>
                            <th scope="col" class="px-3 py-2 text-right">Acties</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($members as $member)
                            @php($name = $member->full_name ?: $member->name ?: 'Onbekend lid')
                            <tr class="hover:bg-zinc-50">
                                <th scope="row" class="px-3 py-2 font-semibold">{{ $name }}</th>
                                <td class="px-3 py-2">{{ $member->personnel_number ?? '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    <flux:badge size="sm" :color="$member->trashed() ? 'zinc' : 'green'">{{ $member->trashed() ? 'Uit dienst' : 'Actief' }}</flux:badge>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <flux:button size="sm" :href="route('charity.members.edit', $member)" :aria-label="'Bewerk '.$name">Bewerken</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-zinc-600">Er zijn nog geen leden.</p>
        @endif
        {{ $members->links() }}
    </div>
</x-layouts.charity>

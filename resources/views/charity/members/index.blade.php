<x-layouts.auth.card wide>
    <div class="space-y-6">
        <x-auth-header :title="__('Lief & Leed-leden')" :description="__('Beheer de leden voor wie een aanvraag kan worden gedaan.')" />
        <x-auth-session-status :status="session('status')" />

        <details @if ($errors->getBag('default')->any()) open @endif>
            <summary class="cursor-pointer font-semibold">Lid toevoegen</summary>
            <form method="POST" action="{{ route('charity.members.store') }}" class="space-y-3 py-3">
                @csrf
                @include('charity.members.fields')
                <flux:button type="submit" variant="primary">Lid toevoegen</flux:button>
            </form>
        </details>

        <details @if ($errors->getBag('import')->any()) open @endif>
            <summary class="cursor-pointer font-semibold">Leden importeren</summary>
            <form method="POST" action="{{ route('charity.members.import') }}" enctype="multipart/form-data" class="space-y-3 py-3">
                @csrf
                <p class="text-sm text-zinc-600">Gebruik het HR-bestand (.xlsx) of de ledenexport als sjabloon. Laat de kolomkoppen staan en vul voor elk nieuw lid een uniek personeelsnummer in. Verwijder bestaande leden uit het importbestand; ze worden niet overschreven.</p>
                <p class="text-sm text-zinc-600">Een UTF-8-CSV met komma's en de kolommen <code>full_name,email,dob,years_of_service</code> blijft mogelijk. Gebruik JJJJ-MM-DD voor CSV-datums. Importeer een lijst niet opnieuw.</p>
                <flux:input name="members_file" label="Excel- of CSV-bestand" type="file" accept=".xlsx,.csv" required />
                @error('members_file', 'import')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
                <flux:button type="submit" variant="primary">Nieuwe leden importeren</flux:button>
            </form>
        </details>

        @if ($members->isNotEmpty())
            <div class="overflow-x-auto rounded-lg border border-zinc-200">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Lief &amp; Leed-leden</caption>
                    <thead class="bg-zinc-50">
                        <tr>
                            <th scope="col" class="px-3 py-2">Naam</th>
                            <th scope="col" class="px-3 py-2">Personeelsnummer</th>
                            <th scope="col" class="px-3 py-2">Status</th>
                            <th scope="col" class="px-3 py-2">Actie</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($members as $member)
                            @php($name = $member->full_name ?: $member->name ?: 'Onbekend lid')
                            <tr>
                                <th scope="row" class="px-3 py-2 font-semibold">{{ $name }}</th>
                                <td class="px-3 py-2">{{ $member->personnel_number ?? '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-2">{{ $member->trashed() ? 'Uit dienst' : 'Actief' }}</td>
                                <td class="px-3 py-2">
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

        <flux:button :href="route('charity.members.export')" class="w-full">Actieve leden exporteren</flux:button>
        <flux:button :href="route('charity.login')" class="w-full">Terug naar Lief &amp; Leed</flux:button>
    </div>
</x-layouts.auth.card>

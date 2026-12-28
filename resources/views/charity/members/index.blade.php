<x-layouts.auth>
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
                <p class="text-sm text-zinc-600">Gebruik het Lief &amp; Leed-Excelbestand (.xlsx) met het personeelsnummer in de kolom Mdw. Een bestaand personeelsnummer wordt niet overschreven. Controleer bestaande leden zonder personeelsnummer vóór het importeren.</p>
                <p class="text-sm text-zinc-600">Een UTF-8-CSV met komma's en de kolommen <code>full_name,email,dob,years_of_service</code> blijft mogelijk. Gebruik JJJJ-MM-DD voor CSV-datums. Importeer een lijst niet opnieuw.</p>
                <flux:input name="members_file" label="Excel- of CSV-bestand" type="file" accept=".xlsx,.csv" required />
                @error('members_file', 'import')
                    <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
                <flux:button type="submit" variant="primary">Nieuwe leden importeren</flux:button>
            </form>
        </details>

        @forelse ($members as $member)
            <div class="space-y-1 rounded-lg border border-zinc-200 p-4 text-sm">
                <p class="font-semibold">{{ $member->full_name ?: $member->name ?: 'Onbekend lid' }} (ID {{ $member->id }})</p>
                <p>{{ $member->trashed() ? 'Uit dienst' : 'Actief' }}</p>
                <flux:button size="sm" :href="route('charity.members.edit', $member)">Bewerken</flux:button>
            </div>
        @empty
            <p class="text-sm text-zinc-600">Er zijn nog geen leden.</p>
        @endforelse
        {{ $members->links() }}

        <flux:button :href="route('charity.members.export')" class="w-full">Actieve leden exporteren</flux:button>
        <flux:button :href="route('charity.login')" class="w-full">Terug naar Lief &amp; Leed</flux:button>
    </div>
</x-layouts.auth>

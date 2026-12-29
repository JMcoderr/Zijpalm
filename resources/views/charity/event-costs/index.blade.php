<x-layouts.auth.card wide>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Bedragen per gelegenheid')"
            :description="__('Bekijk de bedragen en de periodes waarin ze gelden.')"
        />

        <x-auth-session-status :status="session('status')" />

        <div class="space-y-4 rounded-lg border border-zinc-200 p-4">
            <h2 class="font-semibold">Gelegenheden beheren</h2>
            @error('title', 'event')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
            @error('service_milestone_months', 'event')
                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
            <p class="text-sm text-zinc-600">Stel alleen bij een dienstjubileum het aantal maanden in: 150 voor 12,5 jaar, 300 voor 25 jaar of 480 voor 40 jaar.</p>
            <form method="POST" action="{{ route('charity.events.store') }}" class="space-y-2">
                @csrf
                <flux:input name="title" label="Naam van de nieuwe gelegenheid" maxlength="255" required />
                <flux:input name="service_milestone_months" label="Diensttijd in maanden (optioneel)" type="number" min="1" max="1200" />
                <flux:button type="submit" variant="filled">Gelegenheid toevoegen</flux:button>
            </form>

            @foreach ($events as $event)
                <details>
                    <summary class="cursor-pointer text-sm">{{ $event->title }} aanpassen</summary>
                    <form method="POST" action="{{ route('charity.events.update', $event) }}" class="space-y-2 py-2">
                        @csrf
                        @method('PATCH')
                        <flux:input name="title" label="Naam" maxlength="255" :value="$event->title" required />
                        <flux:input name="service_milestone_months" label="Diensttijd in maanden (optioneel)" type="number" min="1" max="1200" :value="$event->service_milestone_months" />
                        <flux:button type="submit" variant="filled">Gelegenheid opslaan</flux:button>
                    </form>
                </details>
            @endforeach
        </div>

        @if ($events->isNotEmpty())
            <form method="POST" action="{{ route('charity.event-costs.store') }}" class="space-y-4 rounded-lg border border-zinc-200 p-4">
                @csrf

                <h2 class="font-semibold">Nieuw bedrag toevoegen</h2>
                <flux:select name="charity_event_id" label="Gelegenheid" required>
                    <option value="">Kies een gelegenheid</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected(old('charity_event_id') == $event->id)>{{ $event->title }}</option>
                    @endforeach
                </flux:select>
                <flux:input name="amount" label="Bedrag in euro" type="number" step="0.01" min="0.01" :value="old('amount')" required />
                <flux:input name="start_date" label="Geldig vanaf" type="date" :value="old('start_date')" required />
                <flux:input name="end_date" label="Geldig tot (niet inbegrepen)" type="date" :value="old('end_date')" />
                <p class="text-sm text-zinc-600">De periode loopt vanaf middernacht Nederlandse tijd. Laat de einddatum leeg voor een bedrag zonder einddatum.</p>
                <flux:button type="submit" variant="primary">Bedrag toevoegen</flux:button>
            </form>
        @else
            <p class="text-sm text-zinc-600">Er zijn nog geen gelegenheden. Je kunt daarom nog geen bedrag toevoegen.</p>
        @endif
        @error('closing_date', 'closePeriod')
            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
        @enderror

        <div class="grid gap-3 md:grid-cols-2">
            @forelse ($eventCosts as $eventCost)
                <div class="space-y-1 rounded-lg border border-zinc-200 p-4 text-sm">
                    <h2 class="font-semibold">{{ $eventCost->event->title }}</h2>
                    <p>Bedrag: &euro; {{ number_format((float) $eventCost->amount, 2, ',', '.') }}</p>
                    <p>Geldig vanaf: {{ $eventCost->start_date->setTimezone($timezone)->format('d-m-Y') }}</p>
                    <p>Geldig tot: {{ $eventCost->end_date?->setTimezone($timezone)->format('d-m-Y') ?? 'Geen einddatum' }}</p>
                    @if ($eventCost->end_date === null)
                        <details>
                            <summary class="cursor-pointer">Periode afsluiten</summary>
                            <form method="POST" action="{{ route('charity.event-costs.close', $eventCost) }}" class="space-y-2 py-2">
                                @csrf
                                @method('PATCH')
                                <flux:input name="closing_date" label="Geldig tot (niet inbegrepen)" type="date" required />
                                <flux:button type="submit" variant="filled">Einddatum instellen</flux:button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <p class="text-sm text-zinc-600">Er zijn nog geen bedragen ingesteld.</p>
            @endforelse
        </div>

        {{ $eventCosts->links() }}

        <flux:button variant="filled" :href="route('charity.login')" class="w-full">
            Terug naar Lief &amp; Leed
        </flux:button>
    </div>
</x-layouts.auth.card>

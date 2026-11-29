<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Bedragen per gelegenheid')"
            :description="__('Bekijk de bedragen en de periodes waarin ze gelden.')"
        />

        <x-auth-session-status :status="session('status')" />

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

        @forelse ($eventCosts as $eventCost)
            <div class="space-y-1 rounded-lg border border-zinc-200 p-4 text-sm">
                <h2 class="font-semibold">{{ $eventCost->event->title }}</h2>
                <p>Bedrag: &euro; {{ number_format((float) $eventCost->amount, 2, ',', '.') }}</p>
                <p>Geldig vanaf: {{ $eventCost->start_date->setTimezone($timezone)->format('d-m-Y H:i') }}</p>
                <p>Geldig tot: {{ $eventCost->end_date?->setTimezone($timezone)->format('d-m-Y H:i') ?? 'Geen einddatum' }}</p>
            </div>
        @empty
            <p class="text-sm text-zinc-600">Er zijn nog geen bedragen ingesteld.</p>
        @endforelse

        {{ $eventCosts->links() }}

        <flux:button variant="filled" :href="route('charity.login')" class="w-full">
            Terug naar Lief &amp; Leed
        </flux:button>
    </div>
</x-layouts.auth>

<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Bedragen per gelegenheid')"
            :description="__('Bekijk de bedragen en de periodes waarin ze gelden.')"
        />

        @forelse ($eventCosts as $eventCost)
            <div class="space-y-1 rounded-lg border border-zinc-200 p-4 text-sm">
                <h2 class="font-semibold">{{ $eventCost->event->title }}</h2>
                <p>Bedrag: &euro; {{ number_format((float) $eventCost->amount, 2, ',', '.') }}</p>
                <p>Geldig vanaf: {{ $eventCost->start_date->format('d-m-Y H:i') }}</p>
                <p>Geldig tot: {{ $eventCost->end_date?->format('d-m-Y H:i') ?? 'Geen einddatum' }}</p>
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

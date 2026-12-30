<x-layouts.charity
    :title="$activeEmail ? __('Welkom bij Lief & Leed') : __('Inloggen bij Lief & Leed')"
    :description="$activeEmail ? null : __('Vraag een eenmalige inloglink aan met het werkadres waarmee je bij Lief & Leed bekend bent.')"
    compact
>
    <div class="flex flex-col gap-6">
        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($activeEmail)
            <div class="space-y-4">
                <p class="text-sm">Je bent ingelogd voor Lief &amp; Leed als <strong class="break-all">{{ $activeEmail }}</strong>.</p>
                <p class="text-sm text-zinc-600">Start een aanvraag of kies een onderdeel in het menu.</p>
                <flux:button variant="primary" :href="route('charity.requests.create')">
                    Nieuwe aanvraag
                </flux:button>
            </div>
        @else
            <form method="POST" action="{{ route('charity.magic.send') }}" class="flex flex-col gap-6">
                @csrf

                <flux:input
                    name="email"
                    :label="__('E-mailadres')"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="naam@organisatie.nl"
                    value="{{ old('email') }}"
                />

                @error('email')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <flux:button variant="primary" type="submit" class="w-full">
                    Stuur een inloglink
                </flux:button>
            </form>
        @endif
    </div>
</x-layouts.charity>

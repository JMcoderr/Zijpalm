<x-layouts.auth>
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Inloggen bij Lief & Leed')"
            :description="__('Gebruik je werk e-mailadres om een eenmalige inloglink aan te vragen.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($activeEmail)
            <div class="space-y-4 text-center">
                <p>Je bent ingelogd voor Lief & Leed als <strong>{{ $activeEmail }}</strong>.</p>
                <flux:button variant="primary" :href="route('charity.requests.create')" class="w-full">
                    Nieuwe aanvraag
                </flux:button>
                @if ($isAdmin)
                    <flux:button variant="filled" :href="route('charity.guide')" class="w-full">
                        Stap-voor-stap uitleg
                    </flux:button>
                    <flux:button variant="filled" :href="route('charity.requests.review')" class="w-full">
                        Aanvragen beoordelen
                    </flux:button>
                    <flux:button variant="filled" :href="route('charity.settings')" class="w-full">
                        Lief &amp; Leed-instellingen
                    </flux:button>
                @endif
                @if ($isSuperAdmin)
                    <flux:button variant="filled" :href="route('charity.requests.payment-overview')" class="w-full">
                        Betaaloverzicht
                    </flux:button>
                    <flux:button variant="filled" :href="route('charity.event-costs.index')" class="w-full">
                        Bedragen per gelegenheid
                    </flux:button>
                    <flux:button variant="filled" :href="route('charity.members.index')" class="w-full">
                        Lief &amp; Leed-leden beheren
                    </flux:button>
                    <flux:button variant="filled" :href="route('charity.admins.index')" class="w-full">
                        Lief &amp; Leed-beheerders
                    </flux:button>
                @endif
                <form method="POST" action="{{ route('charity.logout') }}">
                    @csrf
                    <flux:button type="submit" variant="filled">Uitloggen bij Lief & Leed</flux:button>
                </form>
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
</x-layouts.auth>

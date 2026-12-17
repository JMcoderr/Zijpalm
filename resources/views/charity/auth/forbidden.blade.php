<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Geen toegang tot deze pagina')"
            :description="__('Je bent ingelogd bij Lief & Leed, maar je hebt niet de juiste beheerrechten voor deze pagina.')"
        />

        <div class="space-y-2 rounded-lg border border-zinc-200 p-4 text-sm">
            <p>Op de startpagina zie je welke onderdelen je wel kunt openen.</p>
            <p>Denk je dat je toegang hoort te hebben? Vraag een superbeheerder van Lief &amp; Leed om je rechten te controleren.</p>
        </div>

        <flux:button variant="primary" :href="route('charity.login')" class="w-full">
            Terug naar Lief &amp; Leed
        </flux:button>
    </div>
</x-layouts.auth>

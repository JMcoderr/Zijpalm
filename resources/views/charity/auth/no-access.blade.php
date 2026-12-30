<x-layouts.charity :title="__('Je hebt geen toegang tot Lief & Leed')" standalone>
    <div class="space-y-5">
        <div class="space-y-3 rounded-xl border border-zinc-200 bg-white p-5 text-sm text-zinc-700">
            <p>Met dit e-mailadres kun je niet inloggen. Je staat niet op de ledenlijst van Lief &amp; Leed, of je toegang is verlopen.</p>
            <p>Denk je dat dit niet klopt? Vraag een beheerder van Lief &amp; Leed om je e-mailadres te controleren.</p>
        </div>

        <flux:button variant="primary" :href="route('charity.login')" class="w-full">
            Probeer een ander e-mailadres
        </flux:button>
    </div>
</x-layouts.charity>

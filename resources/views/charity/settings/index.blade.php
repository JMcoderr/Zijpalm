<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header
            :title="__('Lief & Leed-instellingen')"
            :description="__('Pas de link aan die op de openbare Lief & Leed-pagina bij Deelnemers staat.')"
        />
        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('charity.settings.participant-link.update') }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div class="space-y-2">
                <label for="participants_link" class="block text-sm font-medium text-zinc-900">
                    Deelnemerslink
                </label>
                <input
                    id="participants_link"
                    name="participants_link"
                    type="url"
                    value="{{ old('participants_link', $participantsLink) }}"
                    maxlength="2048"
                    required
                    aria-describedby="participants-link-help{{ $errors->has('participants_link') ? ' participants-link-error' : '' }}"
                    @error('participants_link') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-zijpalm-600 focus:outline-none focus:ring-2 focus:ring-zijpalm-600/20"
                >
                <p id="participants-link-help" class="text-sm text-zinc-600">
                    Gebruik een volledige HTTPS-link.
                </p>
                @error('participants_link')
                    <p id="participants-link-error" class="text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-zijpalm-600 px-4 py-2 text-sm font-medium text-white hover:bg-zijpalm-700"
            >
                Deelnemerslink opslaan
            </button>
        </form>

        <a
            href="{{ $participantsLink }}"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex w-full items-center justify-center rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-900 hover:bg-zinc-50"
        >
            Huidige deelnemerslink openen
        </a>

        <flux:button :href="route('charity.login')" class="w-full">Terug naar Lief &amp; Leed</flux:button>
    </div>
</x-layouts.auth>

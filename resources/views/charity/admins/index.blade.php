<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header :title="__('Lief & Leed-beheerders')" :description="__('Geef of verwijder gewone beheerrechten. Superbeheerders worden hier niet gewijzigd.')" />
        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('charity.admins.store') }}" class="space-y-3">
            @csrf
            <flux:input name="employee" label="Werk-e-mailadres" type="email" :value="old('employee')" maxlength="255" required />
            <flux:button type="submit" variant="primary">Beheerder toevoegen</flux:button>
        </form>

        @foreach ($admins as $admin)
            <div class="space-y-2 rounded-lg border border-zinc-200 p-4 text-sm">
                <p>{{ $admin->employee }}</p>
                @if ($admin->hasSuperAccess())
                    <p>Superbeheerder</p>
                @else
                    <form method="POST" action="{{ route('charity.admins.destroy', $admin) }}">
                        @csrf
                        @method('DELETE')
                        <flux:button type="submit" size="sm">Beheerrechten intrekken</flux:button>
                    </form>
                @endif
            </div>
        @endforeach
        {{ $admins->links() }}

        <flux:button :href="route('charity.login')" class="w-full">Terug naar Lief &amp; Leed</flux:button>
    </div>
</x-layouts.auth>

<x-layouts.auth>
    <div class="space-y-6">
        <x-auth-header :title="__('Lid bewerken')" :description="__('Wijzig de gegevens van dit Lief & Leed-lid.')" />
        <form method="POST" action="{{ route('charity.members.update', $member) }}" class="space-y-3">
            @csrf
            @method('PATCH')
            @include('charity.members.fields')
            <flux:button type="submit" variant="primary">Opslaan</flux:button>
        </form>

        <form method="POST" action="{{ $member->trashed() ? route('charity.members.restore', $member) : route('charity.members.archive', $member) }}">
            @csrf
            @method($member->trashed() ? 'PATCH' : 'DELETE')
            <flux:button type="submit">{{ $member->trashed() ? 'Weer actief maken' : 'Uit dienst zetten' }}</flux:button>
        </form>
        <flux:button :href="route('charity.members.index')" class="w-full">Terug naar leden</flux:button>
    </div>
</x-layouts.auth>

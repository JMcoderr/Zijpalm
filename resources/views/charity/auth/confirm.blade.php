<x-layouts.charity :title="__('Inloggen bij Lief & Leed')" :description="__('Bevestig dat je wilt inloggen.')" standalone>
    <div class="flex flex-col gap-6">
        <form method="POST" action="{{ $confirmUrl }}">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full">Inloggen</flux:button>
        </form>
    </div>
</x-layouts.charity>

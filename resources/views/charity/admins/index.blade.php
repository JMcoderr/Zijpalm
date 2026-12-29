<x-layouts.charity
    :title="__('Lief & Leed-beheerders')"
    :description="__('Geef of verwijder gewone beheerrechten. Superbeheerders worden hier niet gewijzigd.')"
>
    <div class="space-y-6">
        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('charity.admins.store') }}" class="flex max-w-xl flex-wrap items-end gap-3">
            @csrf
            <flux:input name="employee" label="Werk-e-mailadres" type="email" :value="old('employee')" maxlength="255" class="min-w-0 flex-1 basis-52" required />
            <flux:button type="submit" variant="primary">Beheerder toevoegen</flux:button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-zinc-200" tabindex="0" role="region" aria-label="Beheerderstabel">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50">
                    <tr>
                        <th scope="col" class="px-3 py-2">Werk-e-mailadres</th>
                        <th scope="col" class="px-3 py-2">Rol</th>
                        <th scope="col" class="px-3 py-2 text-right">Acties</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($admins as $admin)
                        <tr class="hover:bg-zinc-50">
                            <th scope="row" class="px-3 py-2 font-medium">{{ $admin->employee }}</th>
                            <td class="px-3 py-2">{{ $admin->hasSuperAccess() ? 'Superbeheerder' : 'Beheerder' }}</td>
                            <td class="px-3 py-2 text-right">
                                @unless ($admin->hasSuperAccess())
                                    <form method="POST" action="{{ route('charity.admins.destroy', $admin) }}">
                                        @csrf
                                        @method('DELETE')
                                        <flux:button type="submit" size="sm">Beheerrechten intrekken</flux:button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $admins->links() }}
    </div>
</x-layouts.charity>

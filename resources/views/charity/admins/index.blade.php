<x-layouts.charity
    :title="__('Lief & Leed-beheerders')"
    :description="__('Geef of verwijder gewone beheerrechten. Superbeheerders worden hier niet gewijzigd.')"
>
    <div class="space-y-6">
        <x-auth-session-status :status="session('status')" />

        <section class="space-y-3">
            <h2 class="font-semibold">Kies een lid uit de ledenlijst</h2>
            <form method="GET" action="{{ route('charity.admins.index') }}" class="flex max-w-xl flex-wrap items-end gap-3">
                <flux:input name="zoek" label="Naam, e-mailadres of personeelsnummer" :value="$search" maxlength="100" class="min-w-0 flex-1 basis-52" />
                <flux:button type="submit">Zoeken</flux:button>
            </form>
            @error('zoek') <p role="alert">{{ $message }}</p> @enderror
            @if ($members->isNotEmpty())
                <form method="POST" action="{{ route('charity.admins.store') }}" class="flex max-w-xl flex-wrap items-end gap-3">
                    @csrf
                    <flux:select name="member_id" label="Lid" class="min-w-0 flex-1 basis-52" required>
                        <option value="">Kies een lid</option>
                        @foreach ($members->take(25) as $member)
                            <option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>
                                {{ $member->full_name ?: $member->name }} ({{ $member->email }})
                            </option>
                        @endforeach
                    </flux:select>
                    <flux:button type="submit" variant="primary">Beheerder toevoegen</flux:button>
                </form>
                @if ($members->count() > 25)
                    <p class="text-sm text-zinc-600">Niet alle leden staan in de lijst. Zoek op naam of e-mailadres om het juiste lid te vinden.</p>
                @endif
            @else
                <p class="text-sm text-zinc-600">Geen actieve leden met een e-mailadres gevonden.</p>
                @error('member_id') <p role="alert">{{ $message }}</p> @enderror
            @endif
            <details @if ($errors->has('employee')) open @endif>
                <summary class="cursor-pointer">Staat iemand niet in de lijst? Vul het werk-e-mailadres in.</summary>
                <form method="POST" action="{{ route('charity.admins.store') }}" class="mt-2 flex max-w-xl flex-wrap items-end gap-3">
                    @csrf
                    <flux:input name="employee" label="Werk-e-mailadres" type="email" :value="old('employee')" maxlength="255" class="min-w-0 flex-1 basis-52" required />
                    <flux:button type="submit">Beheerder toevoegen</flux:button>
                </form>
            </details>
        </section>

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

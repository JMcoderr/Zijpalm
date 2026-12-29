{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
<x-page-wrapper page="Admin Gebruikers"
                x-data="{
                    importEmployees: {{$errors->importEmployees->any() ? 'true' : 'false'}},
                    importMembers: {{$errors->importMembers->any() ? 'true' : 'false'}},
                    annualInvoice: {{($errors->annualInvoice->any() || $errors->annualInvoiceDefault->any()) ? 'true' : 'false'}}
                }"
                x-init="$watch('importEmployees', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('importMembers', v => document.body.classList.toggle('overflow-hidden', v));
                        $watch('annualInvoice', v => document.body.classList.toggle('overflow-hidden', v));"
>
    <x-zijpalm-div :editable=false color="light">

        <x-admin.layout :heading="__('Leden')" :subheading="__('Bekijk en beheer leden')">
            <div class="grid grid-cols-[min-content_min-content] text-left self-center">
                <div class="font-bold border-b-2 border-e-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ __('Lid type') }}</div>
                <div class="font-bold border-b-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ __('Aantal') }}</div>
                @foreach ($userCounts as $name => $amount)
                    <div class="border-e-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ $name }}</div>
                    <div class="px-4 py-2">{{ $amount }}</div>
                    @if (!$loop->last)
                        <div class="border-b border-[rgba(0,0,0,0.55)] col-span-2 mx-2"></div>
                    @endif
                @endforeach
                <div class="font-bold border-t-2 border-e-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ __('Totaal') }}</div>
                <div class="font-bold border-t-2 border-[rgba(0,0,0,0.55)] px-4 py-2">
                    {{ array_sum($userCounts) }}
                </div>
                <div class="font-bold border-e-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ __('Beheerders') }}</div>
                <div class="font-bold px-4 py-2">{{$admins}}</div>
                <div class="font-bold border-e-2 border-[rgba(0,0,0,0.55)] px-4 py-2">{{ __('Lief & Leed-leden') }}</div>
                <div class="font-bold px-4 py-2">{{ $charityMemberCount }}</div>
            </div>

            {{-- Search the whole member list by name --}}
            <form id="member-search-form" method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap items-end gap-2 justify-center mt-4">
                <div class="flex flex-col text-left">
                    <label class="font-bold text-lg" for="member-search">Zoek een lid op naam</label>
                    <input id="member-search" type="search" name="zoek" value="{{ $search }}" autocomplete="off" placeholder="Bijvoorbeeld: Jan" class="bg-zinc-100 rounded-md shadow-sm px-3 h-11 w-80 max-w-full text-lg focus:outline-0 focus:ring-2 focus:ring-zijpalm-400">
                </div>
                <x-zijpalm-button type="submit" form="member-search-form" label="Zoeken" variant="default" />
                @if($search !== '')
                    <x-zijpalm-button :href="route('admin.users')" type="redirect" variant="default" label="Toon alle leden" />
                @endif
            </form>

            @if($search !== '')
                @php $searchResultCount = array_sum(array_map('count', $userGroups)) + count($deletedUsers); @endphp
                <p class="mt-2 text-lg">
                    @if($searchResultCount === 0)
                        Geen lid gevonden met de naam "{{ $search }}".
                    @else
                        {{ $searchResultCount }} {{ $searchResultCount === 1 ? 'lid gevonden' : 'leden gevonden' }} met de naam "{{ $search }}".
                    @endif
                </p>
            @endif

            {{-- Creates a dropdown with all the members for each user group --}}
            {{-- Also add deleted users here --}}
            <div class="flex flex-row justify-end">
                <x-zijpalm-button :href="route('user.create')" type="redirect" variant="default" label="Lid toevoegen" />

                <x-zijpalm-modal text="Importeer medewerkers" livewire include="import-members" modal="importEmployees" :variables="['id' => 'import-employees-form', 'endpoint' => route('admin.importEmployees'), 'errors' => $errors->importEmployees->all()]" />
                <x-zijpalm-button class="ml-2" type="action" variant="default" label="Importeer medewerkers" x-on:click="importEmployees = true" />

                <x-zijpalm-modal text="Importeer overig" livewire include="import-members" modal="importMembers" :variables="['id' => 'import-members-form', 'endpoint' => route('admin.importMembers'), 'errors' => $errors->importMembers->all()]" />
                <x-zijpalm-button class="ml-2" type="action" variant="default" label="Importeer overig" x-on:click="importMembers = true" />
                <x-zijpalm-button class="ml-2" :href="route('admin.users.export')" type="redirect" variant="default" label="Exporteer ledenlijst" />
                <x-zijpalm-button class="ml-2" :href="route('admin.users.exportDeleted')" type="redirect" variant="default" label="Exporteer oud leden" />

                <x-zijpalm-modal text="Jaarlijkse facturen" modal="annualInvoice">
                    <form id="annual-invoice-form" method="GET" action="{{ route('admin.users.previewAnnualInvoices') }}" class="flex flex-col gap-3">
                        @foreach ($errors->annualInvoice->all() as $error)
                            <p class="text-sm text-red-700" role="alert">{{ $error }}</p>
                        @endforeach
                        <x-input-field type="number" id="amount" name="amount" label="Bedrag voor deze factuurronde (€)" min="0.01" step="0.01" :value="$annualInvoiceDefault" background="bg-white" required />
                        <x-input-field type="number" id="year" name="year" label="Factuurjaar" min="2000" max="2100" :value="now()->year" background="bg-white" required />
                        <x-zijpalm-button type="submit" form="annual-invoice-form" label="Bekijk facturen" variant="obvious" center="horizontal"/>
                    </form>
                    <form id="annual-invoice-default-form" method="POST" action="{{ route('admin.users.updateAnnualInvoiceDefault') }}" class="flex flex-col gap-3">
                        @csrf
                        @method('PATCH')
                        @error('default_amount', 'annualInvoiceDefault')
                            <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                        <x-input-field type="number" id="default_amount" name="default_amount" label="Standaardbedrag voor volgende rondes (€)" min="0.01" max="99999999.99" step="0.01" :value="$annualInvoiceDefault" background="bg-white" required />
                        <x-zijpalm-button type="submit" form="annual-invoice-default-form" label="Standaardbedrag opslaan" variant="default" center="horizontal"/>
                    </form>
                </x-zijpalm-modal>
                <x-zijpalm-button class="ml-2" type="action" variant="default" label="Jaarfacturen" x-on:click="annualInvoice = true" />
                {{--                                <x-zijpalm-button href="#" label="Importeer medewerkers" />--}}
            </div>
            @foreach (array_merge($userGroups, ['Oud leden (Meest recent verwijderde eerst)' => $deletedUsers]) as $name => $members)
                @if (count($members) > 0)
                    {{-- Open the groups right away when someone is searching --}}
                    <x-dropdown :title="$name" :open="$search !== ''" class="flex flex-col gap-2">
                        @if($name == 'Medewerkers')
                            @foreach ($members as $member)
                                {{-- If the member is an admin, show a star next to their name --}}
                                <x-admin.card :title="$member->name" :email="$member->email" :href="route('user.edit', $member)" :buttons="['edit' => route('user.edit', $member)]" :icons="$member->is_admin ? ['star'] : []" :variables="[['text' => 'Ingangsdatum: ' . ($member->membership_start_date?->format('d-m-Y') ?? '-'), 'tag' => 'h3', 'class' => 'font-semibold text-gray-800 whitespace-nowrap']]" />
                            @endforeach
                        @elseif($name == 'Oud leden (Meest recent verwijderde eerst)')
                            @foreach ($members as $member)
                                @php
                                    $formerRole = match($member->type?->value ?? $member->type) {
                                        'medewerker' => 'Medewerker',
                                        'stagiair' => 'Stagiair',
                                        'inhuur' => 'Inhuur',
                                        'gepensioneerde' => 'Gepensioneerde',
                                        'erelid' => 'Erelid',
                                        default => 'Onbekend',
                                    };

                                    $movedToOldDate = $member->deleted_at?->format('d-m-Y') ?? '-';
                                @endphp
                                {{-- If the member is an admin, show a star next to their name --}}
                                <x-admin.card
                                    :title="$member->name"
                                    :email="$member->email"
                                    :href="route('user.edit', $member)"
                                    :buttons="['edit' => route('user.edit', $member), 'reinstate' => route('admin.reinstateUser', $member), 'permanent_delete' => route('admin.permanentlyDeleteUser', $member)]"
                                    :icons="$member->is_admin ? ['star'] : []"
                                    :variables="[
                                        ['text' => 'Oud sinds: ' . $movedToOldDate, 'tag' => 'h3', 'class' => 'font-semibold text-gray-800 whitespace-nowrap'],
                                        ['text' => 'Vorige rol: ' . $formerRole, 'tag' => 'h3', 'class' => 'font-semibold text-gray-800 whitespace-nowrap'],
                                    ]"
                                />
                            @endforeach
                        @else
                            @foreach ($members as $member)
                                {{-- If the member is an admin, show a star next to their name --}}
                                <x-admin.card :title="$member->name" :email="$member->email" :href="route('user.edit', $member)" :buttons="['edit' => route('user.edit', $member), 'delete' => route('admin.removeUser', $member)]" :icons="$member->is_admin ? ['star'] : []" :variables="[['text' => 'Ingangsdatum: ' . ($member->membership_start_date?->format('d-m-Y') ?? '-'), 'tag' => 'h3', 'class' => 'font-semibold text-gray-800 whitespace-nowrap']]" />
                            @endforeach
                        @endif
                    </x-dropdown>
                @endif
            @endforeach
        </x-admin.layout>
    </x-zijpalm-div>
</x-page-wrapper>

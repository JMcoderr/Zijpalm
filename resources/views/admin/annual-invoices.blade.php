<x-page-wrapper page="Jaarfacturen">
    <x-zijpalm-div :editable="false" color="light">
        <x-admin.layout heading="Jaarfacturen {{ $year }}" subheading="Controleer de ontvangers en pas indien nodig het bedrag per persoon aan.">
            @error('amounts', 'annualInvoice')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
            @error('year', 'annualInvoice')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
            @error('form_complete', 'annualInvoice')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
            @foreach ($errors->annualInvoice->get('activities*') as $messages)
                @foreach ($messages as $message)
                    <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                @endforeach
            @endforeach

            @if ($users->isEmpty())
                <p>Er zijn geen actieve gepensioneerden met een e-mailadres om te factureren.</p>
            @else
                <p>Er wordt pas iets verstuurd als je op <strong>Verstuur facturen</strong> klikt.</p>

                <form id="annual-invoice-send" method="POST" action="{{ route('admin.users.sendAnnualInvoices') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="year" value="{{ $year }}">

                    @if ($weeklyActivities->isNotEmpty())
                        <fieldset class="space-y-2 rounded-lg border border-zinc-200 p-4 text-left">
                            <legend class="font-semibold">Jaartarieven voor wekelijkse activiteiten</legend>
                            <p class="text-sm">Vul alleen de tarieven in die je in deze factuurronde gebruikt. Een gekozen activiteit wordt één keer boven op de contributie gerekend.</p>
                            @foreach ($weeklyActivities as $activity)
                                <div>
                                    <label for="activity-rate-{{ $activity->id }}" class="block text-sm">{{ $activity->title }} (&euro; per jaar)</label>
                                    <input type="number" id="activity-rate-{{ $activity->id }}" name="activity_rates[{{ $activity->id }}]"
                                        value="{{ old('activity_rates.'.$activity->id) }}" min="0.01" step="0.01" class="rounded-md border border-zinc-300 px-3 py-2">
                                    @error('activity_rates.'.$activity->id, 'annualInvoice')
                                        <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </fieldset>
                    @endif

                    @foreach ($users as $user)
                        <div class="space-y-2 rounded-lg border border-zinc-200 p-4 text-left">
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-sm">{{ $user->email }}</p>
                            <label for="invoice-amount-{{ $user->id }}" class="block text-sm">
                                Contributie voor {{ $user->name }} (&euro;, zonder activiteiten)
                            </label>
                            <input
                                type="number"
                                id="invoice-amount-{{ $user->id }}"
                                name="amounts[{{ $user->id }}]"
                                value="{{ old('amounts.' . $user->id, $amount) }}"
                                min="0.01"
                                step="0.01"
                                class="rounded-md border border-zinc-300 px-3 py-2"
                                required
                            >
                            @error('amounts.' . $user->id, 'annualInvoice')
                                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                            @enderror
                            @if ($weeklyActivities->isNotEmpty())
                                <fieldset class="space-y-2">
                                    <legend class="text-sm">Wekelijkse activiteiten voor {{ $user->name }}</legend>
                                    @foreach ($weeklyActivities as $activity)
                                        <label class="block text-sm">
                                            <input type="checkbox" name="activities[{{ $user->id }}][]" value="{{ $activity->id }}"
                                                @checked(in_array($activity->id, (array) old('activities.'.$user->id, [])))>
                                            {{ $activity->title }}
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endif
                        </div>
                    @endforeach

                    {{-- A truncated form must not silently drop activity selections. --}}
                    <input type="hidden" name="form_complete" value="1">
                    <x-zijpalm-button type="submit" form="annual-invoice-send" label="Verstuur facturen" variant="obvious" />
                </form>
            @endif

            <x-zijpalm-button :href="route('admin.users')" type="redirect" label="Terug naar leden" />
        </x-admin.layout>
    </x-zijpalm-div>
</x-page-wrapper>

<x-page-wrapper page="Jaarfacturen">
    <x-zijpalm-div :editable="false" color="light">
        <x-admin.layout heading="Jaarfacturen {{ $year }}" subheading="Controleer de ontvangers en pas indien nodig het bedrag per persoon aan.">
            @error('amounts', 'annualInvoice')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
            @error('year', 'annualInvoice')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            @if ($users->isEmpty())
                <p>Er zijn geen actieve gepensioneerden met een e-mailadres om te factureren.</p>
            @else
                <p>Er wordt pas iets verstuurd als je op <strong>Verstuur facturen</strong> klikt.</p>

                <form id="annual-invoice-send" method="POST" action="{{ route('admin.users.sendAnnualInvoices') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="year" value="{{ $year }}">

                    @foreach ($users as $user)
                        <div class="space-y-2 rounded-lg border border-zinc-200 p-4 text-left">
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-sm">{{ $user->email }}</p>
                            <label for="invoice-amount-{{ $user->id }}" class="block text-sm">
                                Bedrag voor {{ $user->name }} (&euro;)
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
                        </div>
                    @endforeach

                    <x-zijpalm-button type="submit" form="annual-invoice-send" label="Verstuur facturen" variant="obvious" />
                </form>
            @endif

            <x-zijpalm-button :href="route('admin.users')" type="redirect" label="Terug naar leden" />
        </x-admin.layout>
    </x-zijpalm-div>
</x-page-wrapper>

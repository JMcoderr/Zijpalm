{{-- This view file shows the activity suggestion form and follows the default Zijpalm page style. --}}
<x-page-wrapper page="Idee voor een activiteit">
    <x-zijpalm-div :editable="false" color="transparent" title="Idee voor een activiteit?" />

    <x-zijpalm-div :editable="false" color="light" width="w-full sm:w-2/3" class="text-zinc-900">
        <p class="font-semibold text-zinc-900">
            Beschrijf je idee hieronder. Je kunt geen bestand meesturen.
        </p>

        <form id="suggestion-form" method="POST" action="{{ route('activity.processSuggestion') }}" class="flex flex-col gap-y-3 mt-4">
            @csrf

            <div>
                <label for="name" class="block font-bold text-zinc-900 mb-1">Je naam</label>
                <input type="text" id="name" name="name" required value="{{ old('name') }}" placeholder="Voornaam en achternaam"
                       class="w-full h-11 px-3 rounded-sm shadow-sm bg-zinc-100 text-black placeholder:text-zinc-700 border border-zinc-300 focus:outline-0" />
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block font-bold text-zinc-900 mb-1">Je e-mailadres</label>
                <input type="email" id="email" name="email" required value="{{ old('email') }}" placeholder="Je e-mailadres"
                       class="w-full h-11 px-3 rounded-sm shadow-sm bg-zinc-100 text-black placeholder:text-zinc-700 border border-zinc-300 focus:outline-0" />
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="activity_name" class="block font-bold text-zinc-900 mb-1">Voor te stellen activiteit</label>
                <input type="text" id="activity_name" name="activity_name" required maxlength="255" value="{{ old('activity_name') }}" placeholder="Naam van je activiteit"
                       class="w-full h-11 px-3 rounded-sm shadow-sm bg-zinc-100 text-black placeholder:text-zinc-700 border border-zinc-300 focus:outline-0" />
                @error('activity_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block font-bold text-zinc-900 mb-1">Beschrijving activiteit</label>
                <textarea id="description" name="description" required rows="10" maxlength="5000"
                          placeholder="Beschrijf hier je activiteit"
                          class="w-full px-3 py-3 rounded-sm shadow-sm bg-zinc-100 text-black placeholder:text-zinc-700 border border-zinc-300 focus:outline-0 resize-y">{{ old('description') }}</textarea>
                <p class="mt-1 text-sm text-zinc-700">Max. 5000 tekens</p>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @error('attachments')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-2 mt-2">
                <x-zijpalm-button type="redirect" :href="route('activity.index')" label="Annuleren" />
                <x-zijpalm-button type="submit" form="suggestion-form" label="Verzenden" />
            </div>
        </form>
    </x-zijpalm-div>

</x-page-wrapper>

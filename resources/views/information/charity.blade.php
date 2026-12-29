{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
<x-page-wrapper page="Lief & Leed">
    <x-zijpalm-div color="transparent" :id="$banner->id" :name="$banner->name" :title="$banner->title" :editable=true :editables="['Titel']" />

    <x-zijpalm-div color="zijpalm" :id="$info->id" :name="$info->name" :title="$info->title" :text="$info->textHTML" :editable=true :editables="['Titel', 'Tekst']" />
    @if ($showCmsContributions)
        <x-zijpalm-div color="light" :id="$contributions->id" :name="$contributions->name" :title="$contributions->title" :text="$contributions->textHTML" :editable=true :editables="['Titel', 'Tekst']" />
    @else
        <x-zijpalm-div color="light" :id="$contributions->id" :name="$contributions->name" :title="$contributions->title" :editable=true :editables="['Titel']">
            @if ($activeEventCosts->isEmpty())
                <p>Er zijn op dit moment geen actieve vergoedingen.</p>
            @else
                <ul class="w-full space-y-2">
                    @foreach ($activeEventCosts as $eventCost)
                        <li class="flex justify-between gap-4">
                            <span>{{ $eventCost->event->title }}</span>
                            <span class="whitespace-nowrap">&euro; {{ number_format((float) $eventCost->amount, 2, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-zijpalm-div>
    @endif

    <div class="flex flex-col md:flex-row justify-center self-center gap-5 lg:w-5/6">
        <x-zijpalm-div class="self-stretch gap-y-2.5 pb-3" :id="$participants->id" :name="$participants->name" :editables="['Tekst']" flex="flex flex-col items-center">
            <flux:icon.user-group class="size-16" />
            <p>{!! $participants->textHTML !!}</p>
            <x-zijpalm-button :href="$participantsLink" target="_blank" rel="noopener noreferrer" :label="$participants->title" margin="mt-auto" />
        </x-zijpalm-div>
        <x-zijpalm-div class="self-stretch gap-y-2.5 pb-3" :id="$contact->id" :name="$contact->name" :editables="['Tekst']" flex="flex flex-col items-center">
            <flux:icon.document-text class="size-16" />
            <p>{!! $contact->textHTML !!}</p>
            <x-zijpalm-button :href="route('charity.requests.create')" :label="$contact->title" margin="mt-auto" />
        </x-zijpalm-div>
    </div>
</x-page-wrapper>

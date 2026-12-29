{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
@php
    $sections = \App\Models\Content::whereIn('name', [
        'homepage-banner',
        'homepage-info',
        'homepage-activity-idea',
    ])->get()->keyBy('name');

    $banner = $sections->get('homepage-banner');
    $info = $sections->get('homepage-info');
    $idea = $sections->get('homepage-activity-idea');
@endphp

<x-page-wrapper page="Home" class="md:min-h-[calc(100vh_-_6rem)] lg:min-h-[calc(100vh_-_7rem)]">
    {{-- Show global status or password-reset fallback --}}
    <div class="max-w-3xl mx-auto mt-4">
        <x-auth-session-status :status="session('status') ?? (request()->query('reset') ? __('Uw wachtwoord is succesvol gereset. U kunt nu inloggen.') : null)" />
    </div>
    {{-- If there is a payment status, show the payment status modal --}}
    @includeWhen(session()->has('payment_status'), 'payments.status', ['status' => session('payment_status')])

    {{-- Title & subtitle --}}
    {{-- id={{$homepageBanner->name}} --}}
    {{-- src={{$homepageBanner->getFile(returns either <a> or <img> link)}} --}}
    @if($banner)
        <x-zijpalm-div :id="$banner->id" :name="$banner->name" color='transparent' :editables="['Titel', 'Tekst']" :title="$banner->title" :text="$banner->textHTML" textSize="text-xl"/>
    @endif

    {{-- Buttons --}}
    <div class="flex flex-wrap items-center justify-items-center justify-center gap-2.5">
        {{-- Button 1 - Leftmost button--}}
        <x-zijpalm-button id="homepage-activity-button" :href="route('activity.index')" label="Activiteiten"/>

        {{-- Button 2 --}}
        <x-zijpalm-button id="homepage-reports-button" :href="route('report.index')" label="Verslagen"/>

        {{-- Button 3 --}}
        @guest
            <x-zijpalm-button id="homepage-become-member-button" href="{{route('information.join')}}" label="Lid Worden"/>
        @endguest
    </div>

    <div aria-hidden="true" class="h-0 md:flex-1"></div>

    {{-- Middle div / Introduction, description --}}
    @if($info)
        <x-zijpalm-div :id="$info->id" :name="$info->name" :editables="['Titel', 'Tekst']" :title="$info->title" :text="$info->textHTML"/>
    @endif

    {{-- Bottom div / Activity idea box --}}
    @if($idea)
        <x-zijpalm-div :id="$idea->id" :name="$idea->name" color="light" :textIsLink=true :href="route('activity.suggestion')" textColor="text-zijpalm-400" :editables="['Titel', 'Tekst']" titleFontSize="text-2xl" :title="$idea->title" :text="$idea->textHTML" />
    @endif
</x-page-wrapper>

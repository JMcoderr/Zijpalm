@props(['title', 'description' => null, 'compact' => false, 'standalone' => false])
@inject('charitySessions', 'App\Services\CharitySessionService')

@php
    $email = $standalone ? null : $charitySessions->activeEmail(request());
    $access = $email === null ? null : \App\Models\CharityAdmin::query()->where('employee', $email)->first();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-svh bg-zinc-50 text-zinc-900 antialiased">
        @if ($email === null)
            <main class="mx-auto flex min-h-svh w-full max-w-sm flex-col justify-center gap-8 px-6 py-10">
                <header class="space-y-2 text-center">
                    <span class="inline-flex items-center gap-2 text-sm font-semibold">
                        <flux:icon.heart class="size-5 text-zijpalm-700" />
                        Lief &amp; Leed
                    </span>
                    <h1 class="text-xl font-semibold">{{ $title }}</h1>
                    @if ($description)
                        <p class="text-sm text-zinc-600">{{ $description }}</p>
                    @endif
                </header>
                {{ $slot }}
                <flux:button variant="outline" icon="arrow-left" :href="route('home')" class="w-full">
                    Terug naar de Zijpalm-homepage
                </flux:button>
            </main>
        @else
            <div class="min-h-svh lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]" x-data="{ menuOpen: false }" x-on:keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.menuToggle.focus(); }">
                <header class="flex items-center justify-between border-b border-zinc-200 bg-white px-4 py-2 lg:hidden">
                    <a class="font-semibold" href="{{ route('charity.login') }}">Lief &amp; Leed</a>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md p-2 text-sm font-medium hover:bg-zinc-100"
                        aria-controls="charity-menu"
                        aria-expanded="false"
                        x-ref="menuToggle"
                        x-bind:aria-expanded="menuOpen"
                        x-on:click="menuOpen = ! menuOpen"
                    >
                        <flux:icon.bars-3 class="size-5" />
                        Menu
                    </button>
                </header>

                <aside id="charity-menu" class="hidden border-zinc-200 bg-zinc-100 lg:sticky lg:top-0 lg:block lg:max-h-svh lg:self-start lg:overflow-y-auto" x-bind:class="{ 'hidden': ! menuOpen }">
                    <div class="flex flex-col gap-5 border-b border-zinc-200 p-4 lg:min-h-svh lg:border-r lg:border-b-0">
                        <a href="{{ route('charity.login') }}" class="hidden items-center gap-3 rounded-lg px-2 py-1 font-semibold lg:flex">
                            <span class="grid size-8 place-items-center rounded-lg bg-zijpalm-700 text-white">
                                <flux:icon.heart class="size-4" />
                            </span>
                            Lief &amp; Leed
                        </a>

                        <flux:sidebar.nav aria-label="Lief &amp; Leed">
                            <flux:sidebar.group heading="Gebruiker">
                                <flux:sidebar.item icon="clipboard-document-list" :href="route('charity.requests.create')">Aanvragen</flux:sidebar.item>
                            </flux:sidebar.group>
                            @if ($access !== null)
                                <flux:sidebar.group heading="Beheerder" class="mt-4">
                                    <flux:sidebar.item icon="inbox" :href="route('charity.requests.review')">Beoordelen</flux:sidebar.item>
                                    <flux:sidebar.item icon="book-open" :href="route('charity.guide')">Stap-voor-stap uitleg</flux:sidebar.item>
                                    <flux:sidebar.item icon="cog-6-tooth" :href="route('charity.settings')">Instellingen</flux:sidebar.item>
                                    <flux:sidebar.item icon="banknotes" :href="route('charity.requests.payment-overview')">Betaaloverzicht</flux:sidebar.item>
                                    <flux:sidebar.item icon="rectangle-stack" :href="route('charity.event-costs.index')">Type aanvragen</flux:sidebar.item>
                                    <flux:sidebar.item icon="users" :href="route('charity.members.index')" :current="request()->routeIs('charity.members.*')">Leden</flux:sidebar.item>
                                </flux:sidebar.group>
                            @endif
                            @if ($access?->hasSuperAccess())
                                <flux:sidebar.group heading="Superbeheerder" class="mt-4">
                                    <flux:sidebar.item icon="user-circle" :href="route('charity.admins.index')">Beheerders</flux:sidebar.item>
                                </flux:sidebar.group>
                            @endif
                        </flux:sidebar.nav>

                        <div class="mt-auto space-y-2 border-t border-zinc-200 pt-4">
                            <p class="break-words px-2 text-sm text-zinc-600">{{ $email }}</p>
                            <form method="POST" action="{{ route('charity.logout') }}">
                                @csrf
                                <flux:button type="submit" variant="subtle" icon="arrow-right-start-on-rectangle">Uitloggen bij Lief &amp; Leed</flux:button>
                            </form>
                        </div>
                    </div>
                </aside>

                <main class="min-w-0 px-4 py-5 sm:px-6 lg:py-6">
                    <div class="mx-auto max-w-7xl">
                        <header class="mb-5 border-b border-zinc-200 pb-4">
                            <p class="mb-1 text-sm text-zinc-600">Lief &amp; Leed</p>
                            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                            @if ($description)
                                <p class="mt-1 text-sm text-zinc-600">{{ $description }}</p>
                            @endif
                        </header>
                        <div @class(['rounded-xl border border-zinc-200 bg-white p-4 sm:p-6', 'max-w-xl' => $compact])>
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            </div>
        @endif
        @fluxScripts
    </body>
</html>

{{-- This view file shows part of the interface and is kept simple so it is easy to follow. --}}
@props([
    'page' => null,
])

@php
    if(!isset($page)){
        throw new Exception("Valid page is required for <x-page-wrapper>");
    }

    $classes = [
        'h-full',
        'w-full',
        'rounded ',
        'text-center',
        'text-white',
        'flex',
        'flex-col',
        'gap-y-5',
    ];
@endphp

{{-- Given page is used in Page Title --}}
<x-layouts.app :title="$page">
    <div {{$attributes->merge(['class' => implode(' ', $classes)])}}>
        @if (session('error'))
            <p class="mx-auto w-fit max-w-full rounded-full bg-zinc-100 px-3 py-1.5 text-sm font-medium text-red-700 shadow-sm" role="alert">{{ session('error') }}</p>
        @elseif (session('success'))
            <p class="mx-auto w-fit max-w-full rounded-full bg-zinc-100 px-3 py-1.5 text-sm font-medium text-emerald-600 shadow-sm" role="status">{{ session('success') }}</p>
        @endif
        {{$slot}}
    </div>
</x-layouts.app>

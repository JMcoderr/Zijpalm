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
            <p class="rounded-lg bg-red-100 p-3 text-red-900" role="alert">{{ session('error') }}</p>
        @elseif (session('success'))
            <p class="rounded-lg bg-green-100 p-3 text-green-900" role="status">{{ session('success') }}</p>
        @endif
        {{$slot}}
    </div>
</x-layouts.app>

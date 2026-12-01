@props(['title' => null])
@php($u = auth()->user())
<x-layouts.dasar :title="$title">
    <nav x-data="{ buka: false }" class="sticky top-0 z-30 bg-brand-900 text-white shadow">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold tracking-tight">
                <span class="rounded bg-white px-1.5 py-0.5 text-sm font-black text-brand-900">AL</span>
                <span>Auto Look <span class="font-normal text-brand-100">· Panel Staf</span></span>
            </a>
            <button @click="buka = !buka" class="rounded p-2 hover:bg-white/10 md:hidden" aria-label="Menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="hidden items-center gap-1 text-sm md:flex">
                @include('partials.menu')
            </div>
        </div>
        <div x-show="buka" x-cloak @click.outside="buka = false" class="space-y-1 border-t border-white/10 px-4 pb-4 pt-2 text-sm md:hidden">
            @include('partials.menu')
        </div>
    </nav>
    <main class="mx-auto max-w-7xl px-4 py-5 pb-24">
        <x-flash />
        {{ $slot }}
    </main>
</x-layouts.dasar>

@props(['title' => null, 'subtitle' => null])
@php
    $u = auth()->user();
    $inisial = collect(explode(' ', $u->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<x-layouts.dasar :title="$title">
    <div x-data="{ menu: false }" class="min-h-screen bg-slate-50">
        {{-- Sidebar --}}
        <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>
        <aside :style="menu && 'translate: 0 0'"
               class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-6 py-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-600 text-sm font-black text-white shadow-sm">AL</span>
                <span class="leading-tight">
                    <span class="block font-bold text-slate-900">Auto Look</span>
                    <span class="block text-xs text-slate-400">Cek Progres · v1</span>
                </span>
            </a>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3">
                @include('partials.menu')
            </nav>
            <div class="m-3 rounded-xl bg-slate-50 p-4 text-xs text-slate-500">
                <p class="font-semibold text-slate-700">Link untuk customer</p>
                <p class="mt-1">Customer cek progres di halaman depan dengan No. Polisi + No. SPK.</p>
                <a href="{{ route('customer.form') }}" target="_blank" class="mt-2 inline-flex items-center gap-1 font-semibold text-brand-700 hover:underline">Buka halaman customer <x-ikon n="buka" class="h-3.5 w-3.5" /></a>
            </div>
        </aside>

        <div class="lg:pl-64">
            {{-- Header --}}
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex items-center gap-3 px-4 py-4 sm:px-8">
                    <button @click="menu = true" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Menu">
                        <x-ikon n="menu" class="h-6 w-6" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-lg font-bold text-slate-900 sm:text-xl">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="hidden truncate text-sm text-slate-500 sm:block">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <form action="{{ route('spk.index') }}" class="relative hidden md:block">
                        <x-ikon n="cari" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input name="q" value="{{ request()->routeIs('spk.index') ? request('q') : '' }}" placeholder="Cari no polisi / SPK..."
                               class="w-64 rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-9 pr-3 text-sm focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-100 focus:outline-none">
                        <input type="hidden" name="status" value="semua">
                    </form>

                    {{-- Notifikasi: mobil yang telat --}}
                    <div x-data="{ buka: false }" class="relative">
                        <button @click="buka = !buka" class="relative rounded-xl border border-slate-200 p-2.5 text-slate-600 hover:bg-slate-50" aria-label="Notifikasi">
                            <x-ikon n="lonceng" />
                            @if ($notifTelat->count())
                                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $notifTelat->count() }}</span>
                            @endif
                        </button>
                        <div x-show="buka" x-cloak @click.outside="buka = false" class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                            <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Mobil lewat target ({{ $notifTelat->count() }})</p>
                            <div class="max-h-80 overflow-y-auto">
                                @forelse ($notifTelat as $n)
                                    <a href="{{ route('spk.show', $n) }}" class="flex items-start gap-3 px-4 py-3 text-sm hover:bg-slate-50">
                                        <span class="mt-0.5 rounded-lg bg-amber-50 p-1.5 text-amber-600"><x-ikon n="peringatan" class="h-4 w-4" /></span>
                                        <span>
                                            <b>{{ $n->kendaraan->no_polisi }}</b> · {{ $n->tahap?->nama }}
                                            <span class="block text-xs text-slate-500">
                                                {{ $n->isTahapTelat() ? 'Target tahap '.tgl($n->targetUntuk($n->tahap_id)?->target_selesai) : 'Estimasi selesai '.tgl($n->estimasiSelesai()) }}
                                            </span>
                                        </span>
                                    </a>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-slate-500">Semua mobil sesuai target 👍</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Akun --}}
                    <div x-data="{ buka: false }" class="relative">
                        <button @click="buka = !buka" class="flex items-center gap-2 rounded-xl py-1 pl-1 pr-2 hover:bg-slate-50">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $inisial }}</span>
                            <span class="hidden text-left leading-tight sm:block">
                                <span class="block text-sm font-semibold text-slate-800">{{ \Illuminate\Support\Str::limit($u->name, 18) }}</span>
                                <span class="block text-xs text-slate-400">{{ $u->role_label }}</span>
                            </span>
                            <x-ikon n="bawah" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>
                        <div x-show="buka" x-cloak @click.outside="buka = false" class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="flex w-full items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"><x-ikon n="keluar" class="h-4 w-4" /> Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="px-4 py-6 pb-24 sm:px-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.dasar>

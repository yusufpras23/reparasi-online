@props(['title' => null, 'subtitle' => null, 'hero' => false])
@php
    $u = auth()->user();
    $inisial = collect(explode(' ', $u->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<x-layouts.dasar :title="$title">
    <div x-data="{ menu: false }" class="relative min-h-screen overflow-x-hidden bg-[#f4f6fb]">
        {{-- Latar gradasi yang memudar halus (menyatu di belakang sidebar & konten) --}}
        <div class="bg-hero fade-bawah pointer-events-none absolute inset-x-0 top-0 {{ $hero ? 'h-[720px] sm:h-[480px]' : 'h-[300px]' }}"></div>
        <div class="pointer-events-none absolute -top-40 right-10 h-96 w-96 rounded-full bg-indigo-400/30 blur-3xl"></div>

        {{-- Sidebar: kartu melayang --}}
        <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>
        <div :style="menu && 'translate: 0 0'"
             class="fixed inset-y-0 left-0 z-50 w-[280px] -translate-x-full p-4 transition-transform lg:translate-x-0 lg:p-5 lg:pr-0">
            <aside class="flex h-full flex-col rounded-[28px] bg-white/95 p-4 shadow-[0_20px_60px_-20px_rgba(0,26,93,0.45)] backdrop-blur">
                <a href="{{ route('dashboard') }}" class="bg-hero mb-6 flex items-center gap-3 rounded-2xl p-4 text-white">
                    <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="h-12 w-12 shrink-0 rounded-full ring-2 ring-white/30">
                    <span class="leading-tight">
                        <span class="block font-bold">Auto Look</span>
                        <span class="block text-xs text-white/60">Body Specialist</span>
                    </span>
                </a>
                <nav class="flex-1 space-y-1 overflow-y-auto">
                    @include('partials.menu')
                </nav>
                <a href="{{ route('customer.form') }}" target="_blank" class="mt-3 block rounded-2xl bg-emerald-50 p-4 text-xs text-emerald-800 hover:bg-emerald-100">
                    <span class="flex items-center gap-1 font-semibold">Halaman customer <x-ikon n="buka" class="h-3.5 w-3.5" /></span>
                    <span class="mt-1 block text-emerald-700/80">Customer cek progres pakai No. Polisi + No. SPK</span>
                </a>
            </aside>
        </div>

        <div class="relative z-10 lg:pl-[280px]">
            {{-- Header transparan di atas gradasi --}}
            <header class="flex items-center gap-3 px-4 pb-4 pt-5 sm:px-8 lg:pt-8">
                <button @click="menu = true" class="-ml-1 rounded-xl p-2 text-white hover:bg-white/10 lg:hidden" aria-label="Menu">
                    <x-ikon n="menu" class="h-6 w-6" />
                </button>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-xl font-bold text-white sm:text-2xl">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="hidden truncate text-sm text-white/70 sm:block">{{ $subtitle }}</p>
                    @endif
                </div>
                <form action="{{ route('spk.index') }}" class="relative hidden md:block">
                    <x-ikon n="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-white/60" />
                    <input name="q" value="{{ request()->routeIs('spk.index') ? request('q') : '' }}" placeholder="Cari no polisi / SPK"
                           class="w-72 rounded-2xl border-0 bg-white/10 py-2.5 pl-10 pr-3 text-sm text-white ring-1 ring-white/15 placeholder:text-white/60 focus:bg-white/15 focus:ring-white/40 focus:outline-none">
                    <input type="hidden" name="status" value="semua">
                </form>

                {{-- Notifikasi: mobil yang telat --}}
                <div x-data="{ buka: false }" class="relative">
                    <button @click="buka = !buka" class="relative rounded-2xl bg-white/10 p-2.5 text-white ring-1 ring-white/15 hover:bg-white/15" aria-label="Notifikasi">
                        <x-ikon n="lonceng" />
                        @if ($notifTelat->count())
                            <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-[#1d3a8a]">{{ $notifTelat->count() }}</span>
                        @endif
                    </button>
                    <div x-show="buka" x-cloak @click.outside="buka = false" class="absolute right-0 z-40 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-100">
                        <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Mobil lewat target ({{ $notifTelat->count() }})</p>
                        <div class="max-h-80 overflow-y-auto">
                            @forelse ($notifTelat as $n)
                                <a href="{{ route('spk.show', $n) }}" class="flex items-start gap-3 px-4 py-3 text-sm hover:bg-slate-50">
                                    <span class="mt-0.5 rounded-xl bg-rose-50 p-1.5 text-rose-600"><x-ikon n="peringatan" class="h-4 w-4" /></span>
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
                    <button @click="buka = !buka" class="flex items-center gap-2 rounded-2xl bg-white/10 py-1.5 pl-1.5 pr-1.5 text-white ring-1 ring-white/15 hover:bg-white/15 sm:pr-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white text-xs font-bold text-brand-700">{{ $inisial }}</span>
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block text-sm font-semibold">{{ \Illuminate\Support\Str::limit($u->name, 16) }}</span>
                            <span class="block text-[11px] text-white/60">{{ $u->role_label }}</span>
                        </span>
                    </button>
                    <div x-show="buka" x-cloak @click.outside="buka = false" class="absolute right-0 z-40 mt-2 w-48 overflow-hidden rounded-2xl bg-white py-1 shadow-xl ring-1 ring-slate-100">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50"><x-ikon n="keluar" class="h-4 w-4" /> Keluar</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="px-4 pb-24 pt-2 sm:px-8">
                @if ($hero)
                    <x-flash />
                    {{ $slot }}
                @else
                    {{-- Konten di dalam panel lembut yang mengambang di atas gradasi --}}
                    <div class="rounded-[28px] bg-[#f8f9fc]/95 p-4 shadow-[0_20px_60px_-24px_rgba(15,23,42,0.30)] backdrop-blur sm:p-7">
                        <x-flash />
                        {{ $slot }}
                    </div>
                @endif
            </main>
        </div>
    </div>
</x-layouts.dasar>

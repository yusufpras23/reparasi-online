@php
    $waBengkel = \App\Models\Perbaikan::nomorWa(config('bengkel.wa'));
@endphp
<x-layouts.dasar title="Cek Progres Perbaikan">
    <div class="relative min-h-screen overflow-hidden bg-[#f4f6fb]">
        {{-- Latar gradasi atas --}}
        <div class="bg-hero absolute inset-x-0 top-0 h-[330px] rounded-b-[40px] sm:h-[380px]"></div>
        <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-indigo-400/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-24 top-40 h-60 w-60 rounded-full bg-sky-400/20 blur-3xl"></div>

        <div class="relative mx-auto max-w-md px-5 pb-10 pt-8 sm:pt-12">
            {{-- Logo + login staf --}}
            <div class="flex items-center justify-between text-white">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="h-11 w-11 rounded-full bg-white ring-2 ring-white/30">
                    <div class="leading-tight">
                        <p class="font-bold">Auto Look</p>
                        <p class="text-xs text-white/60">Body Specialist</p>
                    </div>
                </div>
                <a href="{{ route('login') }}" class="rounded-full bg-white/15 px-3 py-1 text-xs ring-1 ring-white/20 hover:bg-white/25">Login staf</a>
            </div>

            <h1 class="mt-8 text-[28px] font-bold leading-tight text-white">Pantau perbaikan mobil Anda, <span class="text-indigo-200">kapan saja.</span></h1>
            <p class="mt-2 text-sm text-white/70">Tanpa daftar, tanpa login. Cukup nomor polisi dan nomor SPK.</p>

            {{-- Form --}}
            <form method="POST" action="{{ route('customer.cari') }}" x-data="{ plat: @js(old('no_polisi', '')) }"
                  class="mt-6 rounded-[28px] bg-white p-5 shadow-[0_20px_60px_-20px_rgba(0,26,93,0.35)]">
                @csrf
                <x-flash />

                <div class="flex gap-3">
                    <span class="bg-hero flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white">1</span>
                    <div class="min-w-0 flex-1">
                        <label for="no_polisi" class="font-semibold">Nomor polisi mobil</label>
                        {{-- Kolom berbentuk plat nomor --}}
                        <div class="mt-2 rounded-xl bg-slate-900 p-1 shadow-md">
                            <div class="rounded-lg border border-white/40">
                                <input id="no_polisi" name="no_polisi" x-model="plat" @input="plat = plat.toUpperCase()" required autocomplete="off" autocapitalize="characters"
                                       placeholder="B 1377 CZL"
                                       class="w-full border-0 bg-transparent py-3 text-center text-2xl font-black tracking-[0.18em] text-white placeholder:text-white/30 focus:outline-none focus:ring-0">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ml-4 h-4 border-l-2 border-dashed border-indigo-100"></div>

                <div class="flex gap-3">
                    <span class="bg-hero flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white">2</span>
                    <div class="min-w-0 flex-1">
                        <label for="no_spk" class="font-semibold">Nomor SPK</label>
                        <p class="text-xs text-slate-400">dikirim Service Advisor lewat WhatsApp</p>
                        <input id="no_spk" name="no_spk" value="{{ old('no_spk') }}" class="input mt-2 !py-3 text-base" placeholder="Contoh: 112" inputmode="numeric" required>
                    </div>
                </div>

                <button class="btn-primary mt-5 w-full !rounded-2xl !py-3.5 text-base shadow-lg shadow-brand-600/30">
                    <x-ikon n="cari" class="h-5 w-5" /> Lihat Progres
                </button>
                <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-slate-400">
                    <x-ikon n="gembok" class="h-3.5 w-3.5" /> Data hanya bisa dilihat dengan kedua nomor
                </p>
            </form>

            {{-- Yang bisa dilihat customer --}}
            <div class="mt-4 grid grid-cols-3 gap-3 text-center text-[11px] leading-snug text-slate-600">
                <div class="rounded-2xl bg-white p-3 shadow-sm">
                    <span class="mx-auto mb-1.5 flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-ikon n="jam" class="h-5 w-5" /></span>
                    Tahap & estimasi selesai
                </div>
                <div class="rounded-2xl bg-white p-3 shadow-sm">
                    <span class="mx-auto mb-1.5 flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><x-ikon n="kamera" class="h-5 w-5" /></span>
                    Foto pengerjaan
                </div>
                <div class="rounded-2xl bg-white p-3 shadow-sm">
                    <span class="mx-auto mb-1.5 flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-ikon n="wa" class="h-5 w-5" /></span>
                    Tanya SA langsung
                </div>
            </div>

            {{-- Info bengkel --}}
            <div class="mt-4 flex items-center gap-3 rounded-[24px] bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-500"><x-ikon n="lokasi" class="h-5 w-5" /></span>
                <div class="min-w-0 flex-1 text-sm">
                    <p class="font-semibold">Bengkel Auto Look</p>
                    <p class="text-xs text-slate-500">{{ config('bengkel.jam_buka') }}</p>
                    @if (config('bengkel.alamat'))
                        <p class="truncate text-xs text-slate-400">{{ config('bengkel.alamat') }}</p>
                    @endif
                </div>
                @if ($waBengkel)
                    <a href="https://wa.me/{{ $waBengkel }}?text={{ rawurlencode('Halo Auto Look, saya ingin bertanya tentang perbaikan mobil saya.') }}" target="_blank" rel="noopener"
                       class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/30 hover:bg-emerald-600" aria-label="WhatsApp bengkel">
                        <x-ikon n="wa" class="h-5 w-5" />
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-layouts.dasar>

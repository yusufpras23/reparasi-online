@php
    $warnaKolom = ['menunggu' => 'bg-slate-400'];
    $palet = ['bg-indigo-500', 'bg-violet-500', 'bg-amber-500', 'bg-rose-500', 'bg-sky-500', 'bg-cyan-500', 'bg-fuchsia-500', 'bg-emerald-500'];
@endphp
<x-staf title="Dashboard" subtitle="Pantau semua mobil di bengkel per tahap pengerjaan — kartu bertanda merah berarti lewat target" hero>
    @if ($ringkas['belum_target'] && auth()->user()->bisaAturTarget())
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-amber-400/15 px-4 py-3 text-sm text-amber-50 ring-1 ring-amber-300/30 backdrop-blur">
            <x-ikon n="peringatan" class="h-5 w-5 shrink-0 text-amber-300" />
            <span>Ada <b>{{ $ringkas['belum_target'] }} mobil</b> yang estimasi final & target per tahapnya belum diatur. Buka kartunya lalu klik <b>Atur Target</b>.</span>
        </div>
    @endif

    {{-- Kartu statistik kaca di atas gradasi --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            ['Mobil di Bengkel', $ringkas['di_bengkel'], $ringkas['proses'].' dikerjakan, '.$ringkas['siap'].' siap diambil', 'mobil', false],
            ['Lewat Target', $ringkas['telat'], $ringkas['telat'] ? 'perlu perhatian kepala bengkel' : 'semua sesuai target', 'peringatan', $ringkas['telat'] > 0],
            ['Selesai Hari Ini', $ringkas['selesai_hari_ini'], 'mobil masuk tahap Selesai', 'cek', false],
            ['Rata-rata Lama Perbaikan', $ringkas['rata_hari'] !== null ? str_replace('.', ',', $ringkas['rata_hari']).' hari' : '-', 'dari '.$ringkas['jumlah_selesai_30'].' mobil selesai (30 hari)', 'jam', false],
        ] as [$label, $nilai, $ket, $ikon, $merah])
            <div class="rounded-2xl bg-white/10 p-4 text-white ring-1 ring-white/15 backdrop-blur sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-white/70 sm:text-sm">{{ $label }}</p>
                    <span class="rounded-xl p-2 {{ $merah ? 'bg-rose-500/90' : 'bg-white/15' }}"><x-ikon :n="$ikon" class="h-4 w-4 sm:h-5 sm:w-5" /></span>
                </div>
                <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ $nilai }}</p>
                <p class="mt-1 text-[11px] text-white/60 sm:text-xs">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    {{-- Papan lembut --}}
    <div class="relative mt-6 rounded-[28px] bg-white/90 shadow-[0_20px_60px_-24px_rgba(15,23,42,0.25)] backdrop-blur" x-data="{
            q: '', jenis: '', telat: false,
            cocok(teks, jenis, telat) {
                if (this.q && !teks.replaceAll(' ', '').includes(this.q.toLowerCase().replaceAll(' ', ''))) return false;
                if (this.jenis && !jenis.split(' ').includes(this.jenis)) return false;
                if (this.telat && !telat) return false;
                return true;
            }
        }">
        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-center sm:p-5">
            <div class="relative flex-1 sm:max-w-xs">
                <x-ikon n="cari" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input x-model="q" class="input !pl-9" placeholder="Cari no polisi, SPK, customer...">
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach (['' => 'Semua', 'asuransi' => 'Asuransi', 'umum' => 'Umum'] as $v => $l)
                    <button type="button" @click="jenis = @js($v)"
                            :class="jenis === @js($v) ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/30' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="rounded-xl px-3.5 py-2 text-sm font-medium transition">{{ $l }}</button>
                @endforeach
                <button type="button" @click="telat = !telat"
                        :class="telat ? 'bg-rose-500 text-white shadow-sm shadow-rose-500/30' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                        class="rounded-xl px-3.5 py-2 text-sm font-medium transition">Telat ({{ $ringkas['telat'] }})</button>
            </div>
            @if (auth()->user()->bisaKelolaSpk())
                <a href="{{ route('spk.create') }}" class="btn-primary sm:ml-auto"><x-ikon n="tambah" class="h-4 w-4" /> SPK Baru</a>
            @endif
        </div>

        <div class="overflow-x-auto px-4 pb-5 sm:px-5">
            <div class="flex gap-4" style="min-width: max-content">
                @foreach ($kolom as $key => $list)
                    @php
                        $nama = $key === 'menunggu' ? 'Menunggu' : $tahaps->firstWhere('id', $key)->nama;
                        $dot = $key === 'menunggu' ? 'bg-slate-400' : $palet[($tahaps->firstWhere('id', $key)->urutan - 1) % count($palet)];
                    @endphp
                    <section class="flex w-[270px] shrink-0 flex-col rounded-3xl bg-slate-50 p-1">
                        <h2 class="flex items-center justify-between px-3 py-3">
                            <span class="flex items-center gap-2 font-semibold text-slate-800"><span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ $nama }}</span>
                            <span class="badge bg-white text-slate-500 shadow-sm">{{ $list->unique('kendaraan_id')->count() }}</span>
                        </h2>
                        <div class="max-h-[65vh] space-y-3 overflow-y-auto px-2 pb-2">
                            @forelse ($list->groupBy('kendaraan_id') as $grup)
                                @include('partials.kartu-mobil', ['p' => $grup->sortBy(fn ($x) => (int) $x->no_spk)->first(), 'grup' => $grup->sortBy(fn ($x) => (int) $x->no_spk)])
                            @empty
                                <p class="py-6 text-center text-xs text-slate-400">Tidak ada mobil</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</x-staf>

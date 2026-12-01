@php
    $warnaKolom = ['menunggu' => 'bg-slate-400'];
    $palet = ['bg-indigo-500', 'bg-violet-500', 'bg-amber-500', 'bg-rose-500', 'bg-sky-500', 'bg-cyan-500', 'bg-fuchsia-500', 'bg-emerald-500'];
@endphp
<x-staf title="Dashboard" subtitle="Pantau semua mobil di bengkel per tahap pengerjaan — kartu kuning berarti lewat target">
    @if ($ringkas['belum_target'] && auth()->user()->bisaAturTarget())
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <x-ikon n="peringatan" class="h-5 w-5 shrink-0 text-amber-600" />
            <span>Ada <b>{{ $ringkas['belum_target'] }} mobil</b> yang estimasi final & target per tahapnya belum diatur. Buka kartunya lalu klik <b>Atur Target</b>.</span>
        </div>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([
            ['Mobil di Bengkel', $ringkas['di_bengkel'], $ringkas['proses'].' sedang dikerjakan, '.$ringkas['siap'].' siap diambil', 'mobil', 'bg-brand-50 text-brand-600'],
            ['Lewat Target', $ringkas['telat'], $ringkas['telat'] ? 'perlu perhatian kepala bengkel' : 'semua sesuai target', 'peringatan', 'bg-amber-50 text-amber-600'],
            ['Selesai Hari Ini', $ringkas['selesai_hari_ini'], 'mobil masuk tahap Selesai hari ini', 'cek', 'bg-emerald-50 text-emerald-600'],
            ['Rata-rata Lama Perbaikan', $ringkas['rata_hari'] !== null ? str_replace('.', ',', $ringkas['rata_hari']).' hari' : '-', 'dari '.$ringkas['jumlah_selesai_30'].' mobil selesai (30 hari)', 'jam', 'bg-violet-50 text-violet-600'],
        ] as [$label, $nilai, $ket, $ikon, $warna])
            <div class="card">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
                    <span class="rounded-lg p-2 {{ $warna }}"><x-ikon :n="$ikon" class="h-5 w-5" /></span>
                </div>
                <p class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $nilai }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <div class="card !p-0" x-data="{
            q: '', jenis: '', telat: false,
            cocok(teks, jenis, telat) {
                if (this.q && !teks.includes(this.q.toLowerCase())) return false;
                if (this.jenis && jenis !== this.jenis) return false;
                if (this.telat && !telat) return false;
                return true;
            }
        }">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:p-5">
            <div class="relative flex-1 sm:max-w-xs">
                <x-ikon n="cari" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input x-model="q" class="input !pl-9" placeholder="Cari no polisi, SPK, customer...">
            </div>
            <select x-model="jenis" class="input sm:w-48">
                <option value="">Semua jenis</option>
                <option value="asuransi">Asuransi</option>
                <option value="umum">Umum</option>
            </select>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2.5 text-sm" :class="telat && 'border-amber-400 bg-amber-50 text-amber-800'">
                <input type="checkbox" x-model="telat" class="rounded"> Hanya yang telat
            </label>
            @if (auth()->user()->bisaKelolaSpk())
                <a href="{{ route('spk.create') }}" class="btn-primary sm:ml-auto"><x-ikon n="tambah" class="h-4 w-4" /> SPK Baru</a>
            @endif
        </div>

        <div class="overflow-x-auto p-4 sm:p-5">
            <div class="flex gap-4" style="min-width: max-content">
                @foreach ($kolom as $key => $list)
                    @php
                        $nama = $key === 'menunggu' ? 'Menunggu' : $tahaps->firstWhere('id', $key)->nama;
                        $dot = $key === 'menunggu' ? 'bg-slate-400' : $palet[($tahaps->firstWhere('id', $key)->urutan - 1) % count($palet)];
                    @endphp
                    <section class="flex w-72 shrink-0 flex-col rounded-2xl border border-slate-200 bg-slate-50/60">
                        <h2 class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                            <span class="flex items-center gap-2 font-semibold text-slate-800"><span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ $nama }}</span>
                            <span class="badge bg-white text-slate-600 ring-1 ring-slate-200">{{ $list->count() }}</span>
                        </h2>
                        <div class="max-h-[65vh] space-y-3 overflow-y-auto p-3">
                            @forelse ($list as $p)
                                @include('partials.kartu-mobil')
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

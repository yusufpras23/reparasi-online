@php
    $u = auth()->user();
    $berikut = $p->tahapBerikutnya();
    $grup = $p->bareng();
    $waCust = \App\Models\Perbaikan::nomorWa($p->customer?->no_hp);
    $pesanCust = "Halo {$p->customer?->nama}, mobil {$p->kendaraan->no_polisi} sudah kami terima di Auto Look dengan No. SPK ".$grup->pluck('no_spk')->join(' & ').".\n\nProgres perbaikan bisa dipantau di link berikut:\n{$p->link_customer}\n\nAtau buka halaman cek progres lalu masukkan No. Polisi dan No. SPK di atas. Terima kasih.";
@endphp
<x-staf title="Detail SPK" :subtitle="'SPK '.$p->no_spk.' · '.$p->customer?->nama">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-brand-700 hover:underline">&larr; Dashboard</a>
            <h2 class="text-2xl font-black tracking-wide">{{ $p->kendaraan->no_polisi }}</h2>
            <a href="{{ route('kendaraan.show', $p->kendaraan) }}" class="text-sm text-brand-700 hover:underline">Lihat semua klaim mobil ini &rarr;</a>
            <p class="text-sm text-slate-500">{{ $p->kendaraan->merk_tipe }} · {{ $p->kendaraan->warna }} · SPK {{ $p->no_spk }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="badge bg-brand-50 text-brand-800">{{ $p->status === 'proses' ? 'Tahap: '.$p->tahap?->nama : $p->status_label }}</span>
                <span class="badge {{ $p->isAsuransi() ? 'bg-sky-50 text-sky-800' : 'bg-purple-50 text-purple-800' }}">{{ $p->isAsuransi() ? 'Asuransi '.$p->namaAsuransi() : 'Umum' }}</span>
                @if ($p->isTahapTelat())<span class="badge bg-rose-50 text-rose-700">Tahap lewat target</span>@endif
                @if ($p->isLewatEstimasi())<span class="badge bg-red-100 text-red-700">Lewat estimasi selesai</span>@endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($u->bisaAturTarget() && $p->status !== 'keluar')
                <a href="{{ route('target.edit', $p) }}" class="btn-secondary">Atur Target</a>
            @endif
            @if ($u->bisaKelolaSpk())
                <a href="{{ route('spk.edit', $p) }}" class="btn-secondary">Ubah SPK</a>
            @endif
        </div>
    </div>

    @if ($grup->count() > 1)
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-2xl bg-brand-50 p-4 text-sm text-brand-900">
            <x-ikon n="spk" class="h-5 w-5 shrink-0 text-brand-600" />
            <span>Mobil ini punya <b>{{ $grup->count() }} SPK</b> yang dikerjakan bersama. Update tahap, foto, catatan, target, dan mobil keluar otomatis berlaku untuk semuanya:</span>
            @foreach ($grup as $g)
                @if ($g->is($p))
                    <span class="badge bg-brand-600 text-white">SPK {{ $g->no_spk }}</span>
                @else
                    <a href="{{ route('spk.show', $g) }}" class="badge bg-white text-brand-700 shadow-sm hover:bg-brand-100">SPK {{ $g->no_spk }} &rarr;</a>
                @endif
            @endforeach
        </div>
    @endif

    @if (! $p->estimasi_selesai_final && $p->status !== 'keluar')
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            Estimasi final & target per tahap belum diatur kepala bengkel.
            @if ($u->bisaAturTarget()) <a href="{{ route('target.edit', $p) }}" class="font-semibold underline">Atur sekarang</a> @endif
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            {{-- Aksi utama --}}
            @if ($p->status !== 'keluar')
                <div class="card space-y-3">
                    @if ($berikut)
                        <a href="{{ route('progres.form', $p) }}" class="btn-primary w-full !py-4 text-base">
                            {{ $p->tahap ? 'Selesai '.$p->tahap->nama.' → lanjut '.$berikut->nama : 'Mulai pengerjaan: '.$berikut->nama }}
                        </a>
                    @endif
                    @if ($p->status === 'selesai' && $u->bisaKelolaSpk())
                        <form method="POST" action="{{ route('spk.keluar', $p) }}" class="space-y-2 rounded-lg bg-green-50 p-3">
                            @csrf
                            <p class="font-semibold text-green-800">Serah terima mobil ke customer</p>
                            @if ($grup->count() > 1)
                                <p class="text-xs text-green-800">Berlaku untuk SPK {{ $grup->pluck('no_spk')->join(', ', ' & ') }}.</p>
                            @endif
                            @php
                                $totalOr = $grup->sum(fn ($g) => $g->isAsuransi() ? (int) $g->nilaiOr() : 0);
                            @endphp
                            @if ($grup->contains(fn ($g) => $g->isAsuransi()))
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="or_lunas" value="1"> OR {{ rupiah($totalOr) }} sudah dibayar</label>
                            @endif
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="surat_puas" value="1"> Surat puas sudah ditandatangani</label>
                            <button class="btn-wa w-full">Catat mobil keluar</button>
                        </form>
                    @endif
                    <div class="grid grid-cols-2 gap-2" x-data="{ tersalin: false }">
                        <button type="button" class="btn-secondary"
                                @click="salinTeks(@js($p->link_customer)).then(ok => { tersalin = ok; if (!ok) prompt('Salin link ini:', @js($p->link_customer)); setTimeout(() => tersalin = false, 2000) })">
                            <span x-text="tersalin ? 'Link tersalin ✓' : 'Salin link customer'"></span>
                        </button>
                        @if ($waCust)
                            <a href="https://wa.me/{{ $waCust }}?text={{ rawurlencode($pesanCust) }}" target="_blank" rel="noopener" class="btn-wa">Kirim link via WA</a>
                        @else
                            <a href="{{ $p->link_customer }}" target="_blank" class="btn-secondary">Lihat halaman customer</a>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500">Lompat ke tahap lain (mis. mundur karena ada tambahan kerusakan):
                        @foreach ($tahaps as $t)
                            @if ($t->id !== $p->tahap_id)
                                <a href="{{ route('progres.form', [$p, 'ke' => $t->id]) }}" class="text-brand-700 hover:underline">{{ $t->nama }}</a>@if (! $loop->last), @endif
                            @endif
                        @endforeach
                    </p>
                </div>
            @endif

            <div class="card">
                <h2 class="mb-4 font-bold">Tahap Pengerjaan</h2>
                @include('partials.timeline')
            </div>

            {{-- Foto --}}
            <div class="card" x-data="{ lihat: null }">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-bold">Foto ({{ $p->fotos->count() }})</h2>
                </div>
                @if ($p->status !== 'keluar')
                    <form method="POST" action="{{ route('progres.foto', $p) }}" enctype="multipart/form-data" class="mb-4 grid gap-2 rounded-lg bg-slate-50 p-3 sm:grid-cols-4">
                        @csrf
                        <select name="jenis" class="input">
                            @foreach (\App\Models\Foto::JENIS as $k => $v)
                                <option value="{{ $k }}" @selected($k === ($p->tahap?->kode === 'dempul' ? 'dempul' : ($p->tahap?->kode === 'finishing' ? 'finishing' : 'lainnya')))>{{ $v }}</option>
                            @endforeach
                        </select>
                        <input type="file" name="foto[]" accept="image/*" multiple required class="text-sm sm:col-span-2">
                        <button class="btn-primary">Upload Foto</button>
                    </form>
                @endif
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                    @forelse ($p->fotos as $f)
                        <div class="relative">
                            <button type="button" @click="lihat = @js(['url' => $f->url, 'ket' => $f->jenis_label.' · '.($f->user?->name ?? '-').' · '.tgl($f->created_at, true)])" class="block aspect-square w-full overflow-hidden rounded-lg bg-slate-100">
                                <img src="{{ $f->url }}" loading="lazy" class="h-full w-full object-cover" alt="">
                            </button>
                            <span class="absolute inset-x-0 bottom-0 rounded-b-lg bg-black/55 px-1 text-[10px] text-white">{{ $f->jenis_label }}</span>
                        </div>
                    @empty
                        <p class="col-span-full text-sm text-slate-500">Belum ada foto.</p>
                    @endforelse
                </div>
                <div x-show="lihat" x-cloak @click="lihat = null" @keydown.escape.window="lihat = null" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/90 p-4">
                    <img :src="lihat?.url" class="max-h-[80vh] max-w-full rounded">
                    <p class="mt-2 text-sm text-white" x-text="lihat?.ket"></p>
                </div>
            </div>

            {{-- Riwayat --}}
            <div class="card">
                <h2 class="mb-3 font-bold">Riwayat & Catatan</h2>
                @if ($p->status !== 'keluar')
                    <form method="POST" action="{{ route('progres.catatan', $p) }}" class="mb-4 flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <input name="catatan_customer" class="input" placeholder="Tulis kabar untuk customer, mis. 'Menunggu spare part bumper'" required>
                        <button class="btn-secondary shrink-0">Kirim catatan</button>
                    </form>
                @endif
                <ul class="space-y-3 text-sm">
                    @foreach ($p->logs as $log)
                        <li class="border-l-4 pl-3 {{ $log->alasan ? 'border-amber-400' : 'border-slate-200' }}">
                            <p>{{ $log->catatan_customer ?? '-' }}</p>
                            @if ($log->alasan)
                                <p class="text-amber-700">Alasan terlambat: {{ $log->alasan->nama }}{{ $log->keterangan_terlambat ? ' — '.$log->keterangan_terlambat : '' }}</p>
                            @endif
                            <p class="text-xs text-slate-400">{{ $log->user?->name ?? 'Customer/Sistem' }} · {{ tgl($log->created_at, true) }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card text-sm">
                <h2 class="mb-2 font-bold">Info SPK</h2>
                <dl class="grid grid-cols-2 gap-y-2">
                    <dt class="text-slate-500">Customer</dt><dd>{{ $p->customer?->nama }}</dd>
                    <dt class="text-slate-500">No. HP</dt><dd>{{ $p->customer?->no_hp ?? '-' }}</dd>
                    <dt class="text-slate-500">SA</dt><dd>{{ $p->sa?->name ?? '-' }}</dd>
                    <dt class="text-slate-500">Masuk</dt><dd>{{ tgl($p->tgl_masuk) }}</dd>
                    <dt class="text-slate-500">Estimasi awal</dt><dd>{{ tgl($p->estimasi_selesai_awal) }}</dd>
                    <dt class="text-slate-500">Estimasi final</dt><dd class="font-semibold">{{ tgl($p->estimasi_selesai_final) }}</dd>
                    @if ($p->tgl_keluar)<dt class="text-slate-500">Keluar</dt><dd>{{ tgl($p->tgl_keluar, true) }}</dd>@endif
                    @if (! $p->isAsuransi())
                        <dt class="text-slate-500">Estimasi biaya</dt><dd>{{ $p->estimasi_biaya ? rupiah($p->estimasi_biaya) : '-' }}</dd>
                        <dt class="text-slate-500">Disetujui</dt>
                        <dd>{!! $p->disetujui_customer_at ? '<span class="text-green-700">Ya, '.e(tgl($p->disetujui_customer_at, true)).'</span>' : '<span class="text-red-600">Belum</span>' !!}</dd>
                    @endif
                </dl>
                @if ($p->catatan)<p class="mt-3 rounded bg-slate-50 p-2 text-slate-600">{{ $p->catatan }}</p>@endif
            </div>

            @if ($to = $p->taksasiOrder)
                <div class="card text-sm">
                    <h2 class="mb-2 font-bold">Taksasi Order</h2>
                    <dl class="grid grid-cols-2 gap-y-2">
                        <dt class="text-slate-500">Asuransi</dt><dd>{{ $to->jenisAsuransi?->nama }}</dd>
                        <dt class="text-slate-500">No. TO</dt><dd>{{ $to->no_to }}</dd>
                        <dt class="text-slate-500">No. LKS</dt><dd class="break-all">{{ $to->no_lks ?? '-' }}</dd>
                        <dt class="text-slate-500">Surveyor</dt><dd>{{ $to->surveyor ?? '-' }}</dd>
                        <dt class="text-slate-500">Cabang</dt><dd>{{ $to->cabang ?? '-' }}</dd>
                        <dt class="text-slate-500">Tgl survey</dt><dd>{{ tgl($to->tgl_survey) }}</dd>
                        <dt class="text-slate-500">Tgl terbit</dt><dd>{{ tgl($to->tgl_terbit) }}</dd>
                        <dt class="text-slate-500">Berlaku s/d</dt>
                        <dd class="{{ $to->berlaku_sampai?->isPast() ? 'text-red-600' : '' }}">{{ tgl($to->berlaku_sampai) }}</dd>
                        <dt class="text-slate-500">OR</dt><dd>{{ rupiah($to->nilai_or) }}</dd>
                    </dl>
                </div>
            @endif

            <div class="card text-sm">
                <h2 class="mb-2 font-bold">Kerusakan ({{ $p->kerusakans->count() }} panel)</h2>
                <ul class="divide-y divide-slate-100">
                    @forelse ($p->kerusakans as $k)
                        <li class="flex items-start justify-between gap-2 py-1.5">
                            <span>{{ $k->panel }}@if ($k->keterangan)<span class="block text-xs text-slate-400">{{ $k->keterangan }}</span>@endif</span>
                            <span class="shrink-0 text-right">
                                <span class="badge {{ $k->tindakan === 'ganti' ? 'bg-red-50 text-red-700' : 'bg-slate-100' }}">{{ \App\Models\Kerusakan::TINDAKAN[$k->tindakan] }}</span>
                                <span class="block text-[10px] text-slate-400">{{ \App\Models\Kerusakan::SUMBER[$k->sumber] ?? '' }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="py-1 text-slate-500">Belum diisi.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-staf>

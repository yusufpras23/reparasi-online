{{-- Kartu ringkas satu mobil di dashboard. Variabel: $p --}}
@php
    $tt = $p->targetUntuk($p->tahap_id);
    $telat = $p->isTelat();
@endphp
<a href="{{ route('spk.show', $p) }}"
   x-show="cocok(@js(mb_strtolower($p->kendaraan->no_polisi.' '.$p->no_spk.' '.$p->kendaraan->merk_tipe.' '.$p->customer?->nama)), @js($p->jenis_pengerjaan), @js($telat))"
   class="group block rounded-xl border bg-white p-3.5 transition hover:border-brand-200 hover:shadow-md {{ $telat ? 'border-amber-300' : 'border-slate-200' }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-bold tracking-wide text-slate-900">{{ $p->kendaraan->no_polisi }}</p>
            <p class="truncate text-xs text-slate-500">{{ $p->kendaraan->merk_tipe }}</p>
        </div>
        <x-ikon n="buka" class="h-4 w-4 shrink-0 text-slate-300 group-hover:text-brand-500" />
    </div>
    <p class="mt-2 truncate text-sm text-slate-700">{{ $p->customer?->nama }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-1.5">
        <span class="badge border border-slate-200 bg-white text-slate-600">SPK {{ $p->no_spk }}</span>
        @if ($p->isAsuransi())
            <span class="badge bg-sky-50 text-sky-700">{{ $p->namaAsuransi() ?: 'Asuransi' }}</span>
        @else
            <span class="badge bg-violet-50 text-violet-700">Umum</span>
        @endif
        @if ($telat)
            <span class="badge bg-amber-100 text-amber-800">Telat</span>
        @endif
    </div>
    <div class="mt-3 flex items-center gap-1.5 border-t border-slate-100 pt-2.5 text-xs">
        <x-ikon n="kalender" class="h-3.5 w-3.5 text-slate-400" />
        @if ($p->status === 'selesai')
            <span class="font-medium text-green-700">Siap diambil</span>
        @elseif ($tt?->target_selesai && $p->status === 'proses')
            <span class="text-slate-500">Target tahap</span>
            <b class="{{ $tt->isTelat() ? 'text-amber-700' : 'text-slate-700' }}">{{ tgl($tt->target_selesai) }}</b>
        @elseif (! $p->estimasi_selesai_final)
            <span class="font-medium text-red-600">Target belum diatur</span>
        @else
            <span class="text-slate-500">Estimasi</span> <b class="text-slate-700">{{ tgl($p->estimasiSelesai()) }}</b>
        @endif
    </div>
</a>

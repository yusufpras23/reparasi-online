{{-- Kartu ringkas satu mobil. Variabel: $p --}}
@php($tt = $p->targetUntuk($p->tahap_id))
<a href="{{ route('spk.show', $p) }}" class="block rounded-lg border bg-white p-3 shadow-sm transition hover:shadow {{ $p->isTelat() ? 'border-amber-400 ring-1 ring-amber-200' : 'border-slate-200' }}">
    <div class="flex items-start justify-between gap-2">
        <span class="font-bold tracking-wide">{{ $p->kendaraan->no_polisi }}</span>
        @if ($p->isTelat())
            <span class="badge bg-amber-100 text-amber-800">TELAT</span>
        @endif
    </div>
    <p class="truncate text-xs text-slate-500">{{ $p->kendaraan->merk_tipe }} · {{ $p->customer?->nama }}</p>
    <div class="mt-2 flex flex-wrap gap-x-3 text-xs text-slate-500">
        <span>SPK {{ $p->no_spk }}</span>
        <span class="{{ $p->isAsuransi() ? 'text-brand-700' : 'text-purple-700' }}">{{ $p->isAsuransi() ? 'Asuransi' : 'Umum' }}</span>
    </div>
    <div class="mt-1 text-xs">
        @if ($tt?->target_selesai && $p->status === 'proses')
            Target tahap: <b class="{{ $tt->isTelat() ? 'text-amber-700' : '' }}">{{ tgl($tt->target_selesai) }}</b>
        @elseif (! $p->estimasi_selesai_final && $p->status !== 'selesai')
            <span class="text-red-600">Target belum diatur</span>
        @endif
    </div>
</a>

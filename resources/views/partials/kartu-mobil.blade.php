{{-- Kartu ringkas satu mobil di dashboard. Variabel: $p (SPK utama), $grup (semua SPK mobil ini yang dikerjakan bersama) --}}
@php
    $tt = $p->targetUntuk($p->tahap_id);
    $grup = $grup ?? collect([$p]);
    $telat = $grup->contains(fn ($x) => $x->isTelat());
@endphp
<a href="{{ route('spk.show', $p) }}"
   x-show="cocok(@js(mb_strtolower($p->kendaraan->no_polisi.' '.$grup->pluck('no_spk')->join(' ').' '.$p->kendaraan->merk_tipe.' '.$p->customer?->nama)), @js($grup->pluck('jenis_pengerjaan')->unique()->join(' ')), @js($telat))"
   class="group block rounded-2xl bg-white p-4 shadow-[0_4px_20px_-6px_rgba(15,23,42,0.12)] transition hover:-translate-y-0.5 hover:shadow-[0_10px_30px_-8px_rgba(15,23,42,0.20)] {{ $telat ? 'ring-2 ring-rose-200' : '' }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-bold tracking-wide text-slate-900">{{ $p->kendaraan->no_polisi }}</p>
            <p class="truncate text-xs text-slate-500">{{ $p->kendaraan->merk_tipe }}</p>
        </div>
        @if ($telat)
            <span class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-600">Telat</span>
        @else
            <x-ikon n="buka" class="h-4 w-4 shrink-0 text-slate-300 group-hover:text-brand-500" />
        @endif
    </div>
    @php $ini = collect(explode(' ', (string) $p->customer?->nama))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join(''); @endphp
    <p class="mt-3 flex items-center gap-2 text-sm text-slate-700">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">{{ $ini ?: '?' }}</span>
        <span class="truncate">{{ $p->customer?->nama }}</span>
    </p>
    <div class="mt-3 flex flex-wrap items-center gap-1.5">
        <span class="badge bg-slate-100 text-slate-600">SPK {{ $grup->pluck('no_spk')->join(' & ') }}</span>
        @if ($grup->count() > 1)
            <span class="badge bg-brand-600 text-white">{{ $grup->count() }} SPK</span>
        @endif
        @foreach ($grup->map(fn ($x) => $x->isAsuransi() ? ($x->namaAsuransi() ?: 'Asuransi') : 'Umum')->unique() as $jn)
            <span class="badge {{ $jn === 'Umum' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">{{ $jn }}</span>
        @endforeach
    </div>
    <div class="mt-3 flex items-center gap-1.5 border-t border-slate-100 pt-3 text-xs">
        <x-ikon n="kalender" class="h-3.5 w-3.5 text-slate-400" />
        @if ($p->status === 'selesai')
            <span class="font-medium text-green-700">Siap diambil</span>
        @elseif ($tt?->target_selesai && $p->status === 'proses')
            <span class="text-slate-500">Target tahap</span>
            <b class="{{ $tt->isTelat() ? 'text-rose-600' : 'text-slate-700' }}">{{ tgl($tt->target_selesai) }}</b>
        @elseif (! $p->estimasi_selesai_final)
            <span class="font-medium text-red-600">Target belum diatur</span>
        @else
            <span class="text-slate-500">Estimasi</span> <b class="text-slate-700">{{ tgl($p->estimasiSelesai()) }}</b>
        @endif
    </div>
</a>

{{-- Timeline 8 tahap. Variabel: $p (Perbaikan), $tahaps --}}
<ol class="relative space-y-0">
    @foreach ($tahaps as $t)
        @php
            $tt = $p->targetUntuk($t);
            $sekarang = $p->tahap_id === $t->id && ! in_array($p->status, ['selesai', 'keluar']);
            $beres = $tt?->selesai_at || (in_array($p->status, ['selesai', 'keluar']) && $tt?->mulai_at) || ($t->isSelesai() && in_array($p->status, ['selesai', 'keluar']));
            $telat = $tt?->isTelat() && ($sekarang || $beres);
            $warna = $beres ? 'bg-green-600 text-white' : ($sekarang ? ($telat ? 'bg-amber-500 text-white ring-4 ring-amber-100' : 'bg-brand-700 text-white ring-4 ring-brand-100') : 'bg-slate-200 text-slate-500');
        @endphp
        <li class="relative flex gap-3 pb-5 last:pb-0">
            @unless ($loop->last)
                <span class="absolute left-4 top-8 -ml-px h-full w-0.5 {{ $beres ? 'bg-green-600' : 'bg-slate-200' }}"></span>
            @endunless
            <span class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $warna }}">
                @if ($beres) &#10003; @else {{ $t->urutan }} @endif
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold {{ $sekarang ? 'text-brand-800' : '' }}">{{ $t->nama }}</span>
                    @if ($sekarang)
                        <span class="badge bg-brand-100 text-brand-800">Sedang dikerjakan</span>
                    @endif
                    @if ($telat)
                        <span class="badge bg-amber-100 text-amber-800">Lewat target</span>
                    @endif
                </div>
                <div class="mt-0.5 grid grid-cols-1 gap-x-4 text-xs text-slate-500 sm:grid-cols-2">
                    <span>Target: <b class="text-slate-700">{{ $tt?->target_selesai ? tgl($tt->target_selesai) : 'belum ditetapkan' }}</b></span>
                    <span>
                        @if ($tt?->selesai_at && ! $t->isSelesai())
                            Selesai: <b class="text-slate-700">{{ tgl($tt->selesai_at, true) }}</b>
                        @elseif ($tt?->mulai_at)
                            Mulai: <b class="text-slate-700">{{ tgl($tt->mulai_at, true) }}</b>
                        @endif
                    </span>
                </div>
            </div>
        </li>
    @endforeach
</ol>

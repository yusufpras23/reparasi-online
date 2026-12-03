{{-- Timeline 8 tahap. Variabel: $p (Perbaikan), $tahaps --}}
<ol class="space-y-2">
    @foreach ($tahaps as $t)
        @php
            $tt = $p->targetUntuk($t);
            $sekarang = $p->tahap_id === $t->id && ! in_array($p->status, ['selesai', 'keluar']);
            $beres = $tt?->selesai_at || (in_array($p->status, ['selesai', 'keluar']) && $tt?->mulai_at) || ($t->isSelesai() && in_array($p->status, ['selesai', 'keluar']));
            $telat = $tt?->isTelat() && ($sekarang || $beres);
            $kotak = $beres ? 'bg-emerald-500 text-white' : ($sekarang ? ($telat ? 'bg-rose-500 text-white shadow-md shadow-rose-500/30' : 'bg-hero text-white shadow-md shadow-brand-600/30') : 'bg-slate-100 text-slate-400');
        @endphp
        <li class="flex items-center gap-3 rounded-2xl px-3 py-2.5 {{ $sekarang ? ($telat ? 'bg-rose-50' : 'bg-brand-50') : '' }}">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $kotak }}">
                @if ($beres) <x-ikon n="cek" class="h-4 w-4" /> @else {{ $t->urutan }} @endif
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold {{ $sekarang ? 'text-brand-800' : ($beres ? 'text-slate-800' : 'text-slate-500') }}">{{ $t->nama }}</span>
                    @if ($sekarang)
                        <span class="badge bg-white text-brand-700 shadow-sm">Sedang dikerjakan</span>
                    @endif
                    @if ($telat)
                        <span class="badge bg-rose-100 text-rose-700">Lewat target</span>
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

@php
    $est = $p->estimasiSelesai();
    $wa = \App\Models\Perbaikan::nomorWa($p->sa?->no_hp);
    $pesanWa = "Halo {$p->sa?->name}, saya ingin bertanya tentang perbaikan mobil {$p->kendaraan->no_polisi} (SPK {$p->no_spk}).";
    $statusWarna = match ($p->status) {
        'selesai' => 'bg-emerald-400 text-emerald-950',
        'keluar' => 'bg-white/20 text-white',
        'menunggu' => 'bg-white/20 text-white',
        default => $p->isTelat() ? 'bg-rose-500 text-white' : 'bg-white text-brand-700',
    };
@endphp
<x-layouts.dasar :title="'Progres '.$p->kendaraan->no_polisi">
  <div class="min-h-screen bg-[#f4f6fb]">
    <div class="bg-hero relative overflow-hidden rounded-b-[32px] px-5 pb-24 pt-6 text-white">
        <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-indigo-400/30 blur-3xl"></div>
        <div class="relative mx-auto max-w-2xl">
            <div class="flex items-center justify-between">
                <a href="{{ route('customer.form') }}" class="rounded-xl bg-white/10 px-3 py-1.5 text-sm ring-1 ring-white/15 hover:bg-white/15">&larr; Cek mobil lain</a>
                <span class="flex items-center gap-2 text-sm font-semibold">
                    <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="h-9 w-9 rounded-full bg-white ring-2 ring-white/30">
                    Auto Look
                </span>
            </div>
            <div class="mt-6 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm text-white/70">{{ $p->kendaraan->merk_tipe }} {{ $p->kendaraan->warna ? '· '.$p->kendaraan->warna : '' }}</p>
                    <h1 class="text-3xl font-black tracking-wide">{{ $p->kendaraan->no_polisi }}</h1>
                    <p class="truncate text-sm text-white/70">SPK {{ $grup->pluck('no_spk')->join(' & ') }} · {{ $p->customer?->nama }}</p>
                </div>
                <span class="badge mt-1 shrink-0 {{ $statusWarna }}">{{ $p->status === 'proses' ? $p->tahap?->nama : $p->status_label }}</span>
            </div>
        </div>
    </div>

    <div class="relative mx-auto -mt-16 max-w-2xl space-y-4 px-4 pb-28">
        <x-flash />

        @php
            $persen = $p->persen();
            $keliling = 2 * M_PI * 42;
        @endphp
        <div class="card !rounded-[28px] shadow-[0_20px_60px_-20px_rgba(0,26,93,0.30)]">
            <div class="flex items-center gap-5">
                <div class="relative h-28 w-28 shrink-0">
                    <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                        <defs>
                            <linearGradient id="gradCincin" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#1d3a8a" /><stop offset="100%" stop-color="#6366f1" />
                            </linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="42" fill="none" stroke="#eef2ff" stroke-width="10" />
                        <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $p->isTelat() ? '#f43f5e' : 'url(#gradCincin)' }}" stroke-width="10" stroke-linecap="round"
                                stroke-dasharray="{{ round($keliling, 2) }}" stroke-dashoffset="{{ round($keliling * (1 - $persen / 100), 2) }}" />
                    </svg>
                    <span class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-black text-slate-900">{{ $persen }}%</span>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400">progres</span>
                    </span>
                </div>
                <div class="min-w-0">
                    <p class="text-sm text-slate-500">Estimasi selesai</p>
                    <p class="text-xl font-bold text-slate-900">{{ $est ? tgl($est) : 'Sedang dihitung' }}</p>
                    @if ($est && ! $p->estimasi_selesai_final)
                        <p class="text-xs text-slate-400">perkiraan awal, menunggu cek kepala bengkel</p>
                    @endif
                    @if ($p->status === 'proses')
                        <p class="mt-2 inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">Sekarang: {{ $p->tahap?->nama }}</p>
                    @endif
                </div>
            </div>
            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-slate-500">Tanggal masuk</dt>
                    <dd class="font-semibold">{{ tgl($p->tgl_masuk) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Jenis pengerjaan</dt>
                    <dd class="font-semibold">{{ $grup->map(fn ($g) => $g->isAsuransi() ? 'Asuransi '.$g->namaAsuransi() : 'Umum')->unique()->join(' + ') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Service Advisor</dt>
                    <dd class="font-semibold">{{ $p->sa?->name ?? '-' }}</dd>
                </div>
            </dl>
            @if ($p->status === 'selesai')
                <div class="mt-4 rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800">
                    <b>Mobil Anda sudah selesai dan siap diambil.</b>
                    @php
                        $totalOr = $grup->sum(fn ($g) => $g->isAsuransi() ? (int) $g->nilaiOr() : 0);
                    @endphp
                    @if ($totalOr)
                        Saat pengambilan, mohon siapkan pembayaran OR (risiko sendiri) sebesar <b>{{ rupiah($totalOr) }}</b>.
                    @endif
                </div>
            @endif
        </div>

        @foreach ($grup->filter(fn ($g) => ! $g->isAsuransi() && $g->estimasi_biaya) as $g)
            <div class="card">
                <h2 class="font-bold">Estimasi Biaya{{ $grup->count() > 1 ? ' · SPK '.$g->no_spk : '' }}</h2>
                <p class="mt-1 text-2xl font-black">{{ rupiah($g->estimasi_biaya) }}</p>
                @if ($g->disetujui_customer_at)
                    <p class="mt-2 text-sm text-green-700">&#10003; Anda sudah menyetujui estimasi ini pada {{ tgl($g->disetujui_customer_at, true) }}.</p>
                @else
                    <p class="mt-1 text-sm text-slate-500">Mohon cek rincian kerusakan di bawah. Pengerjaan dimulai setelah Anda setuju.</p>
                    <form method="POST" action="{{ route('customer.setuju', $g->kode_akses) }}" class="mt-3"
                          x-data @submit="if (!confirm('Setujui estimasi biaya {{ rupiah($g->estimasi_biaya) }}?')) $event.preventDefault()">
                        @csrf
                        <button class="btn-primary w-full sm:w-auto">Saya setuju dengan estimasi ini</button>
                    </form>
                @endif
            </div>
        @endforeach

        <div class="card">
            <h2 class="mb-4 font-bold">Tahap Pengerjaan</h2>
            @include('partials.timeline')
        </div>

        @if ($p->logs->isNotEmpty())
            <div class="card">
                <h2 class="mb-3 font-bold">Kabar Terbaru</h2>
                <ul class="space-y-3">
                    @foreach ($p->logs as $log)
                        <li class="rounded-2xl bg-slate-50 px-4 py-3">
                            <p class="text-sm">{{ $log->catatan_customer }}</p>
                            <p class="text-xs text-slate-400">{{ tgl($log->created_at, true) }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($p->fotos->isNotEmpty())
            <div class="card" x-data="{ lihat: null }">
                <h2 class="mb-3 font-bold">Foto Pengerjaan</h2>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach ($p->fotos as $f)
                        <button type="button" @click="lihat = @js(['url' => $f->url, 'ket' => $f->jenis_label.' · '.tgl($f->created_at, true)])" class="group relative aspect-square overflow-hidden rounded-lg bg-slate-100">
                            <img src="{{ $f->url }}" alt="{{ $f->jenis_label }}" loading="lazy" class="h-full w-full object-cover">
                            <span class="absolute inset-x-0 bottom-0 bg-black/50 px-1 py-0.5 text-[10px] text-white">{{ $f->jenis_label }}</span>
                        </button>
                    @endforeach
                </div>
                <div x-show="lihat" x-cloak @click="lihat = null" @keydown.escape.window="lihat = null" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/90 p-4">
                    <img :src="lihat?.url" class="max-h-[80vh] max-w-full rounded">
                    <p class="mt-2 text-sm text-white" x-text="lihat?.ket"></p>
                </div>
            </div>
        @endif

        @if ($spkLain->isNotEmpty())
            <div class="card">
                <h2 class="mb-1 font-bold">SPK Lain untuk {{ $p->kendaraan->no_polisi }}</h2>
                <p class="mb-3 text-sm text-slate-500">Mobil ini punya pengerjaan lain di Auto Look.</p>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($spkLain as $s)
                        <li>
                            <a href="{{ route('customer.progres', $s->kode_akses) }}" class="flex items-center justify-between py-2 hover:text-brand-700">
                                <span>SPK {{ $s->no_spk }} <span class="text-slate-500">· masuk {{ tgl($s->tgl_masuk) }}</span></span>
                                <span class="badge bg-slate-100 text-slate-700">{{ $s->status === 'proses' ? $s->tahap?->nama : $s->status_label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($grup->contains(fn ($g) => $g->kerusakans->isNotEmpty()))
            <div class="card">
                <h2 class="mb-3 font-bold">Rincian Kerusakan</h2>
                @foreach ($grup as $g)
                    @continue($g->kerusakans->isEmpty())
                    @if ($grup->count() > 1)
                        <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-slate-400">SPK {{ $g->no_spk }} · {{ $g->isAsuransi() ? 'Asuransi '.$g->namaAsuransi() : 'Umum' }}</p>
                    @endif
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($g->kerusakans as $k)
                            <li class="flex justify-between py-2">
                                <span>{{ $k->panel }}</span>
                                <span class="badge {{ $k->tindakan === 'ganti' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-700' }}">{{ \App\Models\Kerusakan::TINDAKAN[$k->tindakan] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        @endif
    </div>

  </div>
    @if ($wa)
        <div class="fixed inset-x-5 bottom-5 z-30">
            <div class="mx-auto max-w-2xl">
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener" class="btn-wa w-full !rounded-2xl !py-3.5 shadow-lg shadow-emerald-500/30">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.4 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.4 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.6.3.1.2.1.7-.1 1.3Z"/></svg>
                    Tanya SA lewat WhatsApp
                </a>
            </div>
        </div>
    @endif
</x-layouts.dasar>

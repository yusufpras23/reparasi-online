@php
    $est = $p->estimasiSelesai();
    $wa = \App\Models\Perbaikan::nomorWa($p->sa?->no_hp);
    $pesanWa = "Halo {$p->sa?->name}, saya ingin bertanya tentang perbaikan mobil {$p->kendaraan->no_polisi} (SPK {$p->no_spk}).";
    $statusWarna = match ($p->status) {
        'selesai' => 'bg-green-100 text-green-800',
        'keluar' => 'bg-slate-200 text-slate-700',
        'menunggu' => 'bg-slate-100 text-slate-700',
        default => $p->isTelat() ? 'bg-amber-100 text-amber-800' : 'bg-brand-100 text-brand-800',
    };
@endphp
<x-layouts.dasar :title="'Progres '.$p->kendaraan->no_polisi">
    <div class="bg-brand-900 px-4 pb-20 pt-6 text-white">
        <div class="mx-auto max-w-2xl">
            <div class="flex items-center justify-between">
                <a href="{{ route('customer.form') }}" class="text-sm text-brand-100 hover:underline">&larr; Cek mobil lain</a>
                <span class="flex items-center gap-2 text-sm font-semibold">
                    <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="h-9 w-9 rounded-full bg-white">
                    Auto Look
                </span>
            </div>
            <div class="mt-3 flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-brand-100">{{ $p->kendaraan->merk_tipe }} {{ $p->kendaraan->warna ? '· '.$p->kendaraan->warna : '' }}</p>
                    <h1 class="text-3xl font-black tracking-wide">{{ $p->kendaraan->no_polisi }}</h1>
                    <p class="text-sm text-brand-100">SPK {{ $p->no_spk }} · {{ $p->customer?->nama }}</p>
                </div>
                <span class="badge mt-1 shrink-0 {{ $statusWarna }}">{{ $p->status === 'proses' ? $p->tahap?->nama : $p->status_label }}</span>
            </div>
        </div>
    </div>

    <div class="mx-auto -mt-14 max-w-2xl space-y-4 px-4 pb-28">
        <x-flash />

        <div class="card">
            <div class="mb-2 flex items-end justify-between">
                <span class="text-sm font-medium text-slate-500">Progres</span>
                <span class="text-2xl font-black text-brand-800">{{ $p->persen() }}%</span>
            </div>
            <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $p->isTelat() ? 'bg-amber-500' : 'bg-brand-700' }}" style="width: {{ $p->persen() }}%"></div>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-slate-500">Tanggal masuk</dt>
                    <dd class="font-semibold">{{ tgl($p->tgl_masuk) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Estimasi selesai</dt>
                    <dd class="font-semibold">
                        {{ $est ? tgl($est) : 'Sedang dihitung' }}
                        @if ($est && ! $p->estimasi_selesai_final)
                            <span class="block text-xs font-normal text-slate-400">perkiraan awal, menunggu cek kepala bengkel</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Jenis pengerjaan</dt>
                    <dd class="font-semibold">{{ $p->isAsuransi() ? 'Asuransi '.$p->namaAsuransi() : 'Umum' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Service Advisor</dt>
                    <dd class="font-semibold">{{ $p->sa?->name ?? '-' }}</dd>
                </div>
            </dl>
            @if ($p->status === 'selesai')
                <div class="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">
                    <b>Mobil Anda sudah selesai dan siap diambil.</b>
                    @if ($p->isAsuransi() && $p->nilaiOr())
                        Saat pengambilan, mohon siapkan pembayaran OR (risiko sendiri) sebesar <b>{{ rupiah($p->nilaiOr()) }}</b>.
                    @endif
                </div>
            @endif
        </div>

        @if (! $p->isAsuransi() && $p->estimasi_biaya)
            <div class="card">
                <h2 class="font-bold">Estimasi Biaya</h2>
                <p class="mt-1 text-2xl font-black">{{ rupiah($p->estimasi_biaya) }}</p>
                @if ($p->disetujui_customer_at)
                    <p class="mt-2 text-sm text-green-700">&#10003; Anda sudah menyetujui estimasi ini pada {{ tgl($p->disetujui_customer_at, true) }}.</p>
                @else
                    <p class="mt-1 text-sm text-slate-500">Mohon cek rincian kerusakan di bawah. Pengerjaan dimulai setelah Anda setuju.</p>
                    <form method="POST" action="{{ route('customer.setuju', $p->kode_akses) }}" class="mt-3"
                          x-data @submit="if (!confirm('Setujui estimasi biaya {{ rupiah($p->estimasi_biaya) }}?')) $event.preventDefault()">
                        @csrf
                        <button class="btn-primary w-full sm:w-auto">Saya setuju dengan estimasi ini</button>
                    </form>
                @endif
            </div>
        @endif

        <div class="card">
            <h2 class="mb-4 font-bold">Tahap Pengerjaan</h2>
            @include('partials.timeline')
        </div>

        @if ($p->logs->isNotEmpty())
            <div class="card">
                <h2 class="mb-3 font-bold">Kabar Terbaru</h2>
                <ul class="space-y-3">
                    @foreach ($p->logs as $log)
                        <li class="border-l-4 border-brand-100 pl-3">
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

        @if ($p->kerusakans->isNotEmpty())
            <div class="card">
                <h2 class="mb-3 font-bold">Rincian Kerusakan</h2>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($p->kerusakans as $k)
                        <li class="flex justify-between py-2">
                            <span>{{ $k->panel }}</span>
                            <span class="badge {{ $k->tindakan === 'ganti' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-700' }}">{{ \App\Models\Kerusakan::TINDAKAN[$k->tindakan] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @if ($wa)
        <div class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white/95 p-3 backdrop-blur">
            <div class="mx-auto max-w-2xl">
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener" class="btn-wa w-full">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.4 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.4 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.6.3.1.2.1.7-.1 1.3Z"/></svg>
                    Tanya SA lewat WhatsApp
                </a>
            </div>
        </div>
    @endif
</x-layouts.dasar>

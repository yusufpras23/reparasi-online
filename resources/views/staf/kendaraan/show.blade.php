<x-staf title="Detail Kendaraan" :subtitle="$k->no_polisi.' · '.$k->merk_tipe">
    <a href="{{ route('kendaraan.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Daftar kendaraan</a>

    <div class="card mt-2 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-black tracking-wide">{{ $k->no_polisi }}</h2>
                <p class="text-slate-500">{{ $k->merk_tipe }}</p>
            </div>
            @if (auth()->user()->bisaKelolaSpk())
                <a href="{{ route('spk.create', ['no_polisi' => $k->no_polisi]) }}" class="btn-primary">+ SPK Baru</a>
            @endif
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-4">
            <div><dt class="text-slate-500">Tahun</dt><dd class="font-medium">{{ $k->tahun ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Warna</dt><dd class="font-medium">{{ $k->warna ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">No. Rangka</dt><dd class="font-medium break-all">{{ $k->no_rangka ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">No. Mesin</dt><dd class="font-medium break-all">{{ $k->no_mesin ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Pemilik</dt><dd class="font-medium">{{ $k->customer?->nama ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">No. HP</dt><dd class="font-medium">{{ $k->customer?->no_hp ?? '-' }}</dd></div>
            <div class="col-span-2"><dt class="text-slate-500">Alamat</dt><dd class="font-medium">{{ $k->customer?->alamat ?? '-' }}</dd></div>
        </dl>
    </div>

    <div class="card !p-0 overflow-hidden">
        <h2 class="px-4 pt-4 pb-2 font-bold sm:px-5">Riwayat Klaim ({{ $k->perbaikans->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-2 sm:px-5">No. TO</th>
                        <th class="px-2 py-2">No. SPK</th>
                        <th class="px-2 py-2">Tgl Masuk</th>
                        <th class="px-2 py-2">Tahap Sekarang</th>
                        <th class="px-2 py-2 pr-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($k->perbaikans as $p)
                        <tr onclick="window.location='{{ route('spk.show', $p) }}'" class="cursor-pointer hover:bg-brand-50">
                            <td class="px-4 py-3 sm:px-5">
                                @if ($p->taksasiOrder)
                                    {{ $p->taksasiOrder->no_to }}
                                    <span class="block text-xs text-slate-400">{{ $p->taksasiOrder->jenisAsuransi?->nama }}</span>
                                @else
                                    <span class="text-slate-400">Umum</span>
                                @endif
                            </td>
                            <td class="px-2 py-3"><a href="{{ route('spk.show', $p) }}" class="font-semibold text-brand-700 hover:underline">{{ $p->no_spk }}</a></td>
                            <td class="px-2 py-3 whitespace-nowrap">{{ tgl($p->tgl_masuk) }}</td>
                            <td class="px-2 py-3">{{ in_array($p->status, ['selesai', 'keluar']) ? 'Selesai' : ($p->tahap?->nama ?? 'Belum mulai') }}</td>
                            <td class="px-2 py-3 pr-4">
                                @php
                                    $warna = match ($p->status) {
                                        'keluar' => 'bg-slate-100 text-slate-700',
                                        'selesai' => 'bg-green-100 text-green-800',
                                        'menunggu' => 'bg-slate-100 text-slate-700',
                                        default => $p->isTelat() ? 'bg-amber-100 text-amber-800' : 'bg-brand-100 text-brand-800',
                                    };
                                @endphp
                                <span class="badge whitespace-nowrap {{ $warna }}">{{ $p->status_label }}{{ $p->status === 'proses' && $p->isTelat() ? ' · telat' : '' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-4 text-center text-slate-500">Belum ada klaim.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-staf>

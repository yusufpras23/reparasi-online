<x-staf title="Laporan" subtitle="Ketepatan waktu: durasi aktual vs target per tahap dan alasan keterlambatan">
    <form class="mb-5 flex flex-wrap items-end gap-2">
        <div><label class="label">Dari</label><input type="date" name="dari" value="{{ $dari->format('Y-m-d') }}" class="input"></div>
        <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}" class="input"></div>
        <button class="btn-secondary">Tampilkan</button>
    </form>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="card"><p class="text-xs text-slate-500">Mobil selesai</p><p class="text-2xl font-black">{{ $ringkas['mobil_selesai'] }}</p></div>
        <div class="card"><p class="text-xs text-slate-500">Tepat waktu</p><p class="text-2xl font-black text-green-700">{{ $ringkas['tepat_waktu'] }}
            @if ($ringkas['mobil_selesai'])<span class="text-sm font-normal text-slate-500">({{ round($ringkas['tepat_waktu'] / $ringkas['mobil_selesai'] * 100) }}%)</span>@endif</p></div>
        <div class="card"><p class="text-xs text-slate-500">Rata-rata lama di bengkel</p><p class="text-2xl font-black">{{ $ringkas['rata_hari'] ?? '-' }} <span class="text-sm font-normal">hari</span></p></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <h2 class="mb-3 font-bold">Per Tahap: Aktual vs Target</h2>
            @php($maxPersen = max(1, $perTahap->max('persen_telat')))
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-slate-500">
                    <tr><th class="py-2">Tahap</th><th>Selesai</th><th>Rata-rata durasi</th><th>Telat</th><th class="w-1/3">% telat</th><th class="pl-4">Rata-rata molor</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($perTahap as $r)
                        <tr>
                            <td class="py-2 font-medium">{{ $r['tahap']->nama }}</td>
                            <td>{{ $r['jumlah'] }}</td>
                            <td>{{ $r['rata_jam'] !== null ? ($r['rata_jam'] >= 24 ? round($r['rata_jam'] / 24, 1).' hari' : $r['rata_jam'].' jam') : '-' }}</td>
                            <td>{{ $r['telat'] }}/{{ $r['dengan_target'] }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 rounded bg-slate-100"><div class="h-2 rounded {{ $r['persen_telat'] >= 50 ? 'bg-red-500' : 'bg-amber-400' }}" style="width: {{ $r['persen_telat'] }}%"></div></div>
                                    <span class="w-10 text-right text-xs">{{ $r['persen_telat'] }}%</span>
                                </div>
                            </td>
                            <td class="pl-4">{{ $r['rata_telat_hari'] !== null ? $r['rata_telat_hari'].' hari' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @php($palingMolor = $perTahap->sortByDesc('telat')->first())
            @if ($palingMolor && $palingMolor['telat'])
                <p class="mt-3 rounded bg-amber-50 p-2 text-sm text-amber-800">Tahap yang paling sering molor: <b>{{ $palingMolor['tahap']->nama }}</b> ({{ $palingMolor['telat'] }} kali).</p>
            @endif
        </div>

        <div class="card">
            <h2 class="mb-3 font-bold">Alasan Keterlambatan</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($alasan as $nama => $jml)
                    <li>
                        <div class="flex justify-between"><span>{{ $nama }}</span><b>{{ $jml }}</b></div>
                        <div class="mt-1 h-1.5 rounded bg-slate-100"><div class="h-1.5 rounded bg-brand-600" style="width: {{ $jml / max(1, $alasan->max()) * 100 }}%"></div></div>
                    </li>
                @empty
                    <li class="text-slate-500">Tidak ada keterlambatan tercatat.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="card mt-4 overflow-x-auto">
        <h2 class="mb-3 font-bold">Mobil Selesai: Estimasi vs Aktual</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-xs text-slate-500">
                <tr><th class="py-2">No Polisi</th><th>SPK</th><th>Masuk</th><th>Estimasi</th><th>Selesai aktual</th><th>Molor</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($mobil as $p)
                    <tr>
                        <td class="py-2 font-semibold"><a href="{{ route('spk.show', $p) }}" class="text-brand-700 hover:underline">{{ $p->kendaraan->no_polisi }}</a></td>
                        <td>{{ $p->no_spk }}</td>
                        <td>{{ tgl($p->tgl_masuk) }}</td>
                        <td>{{ tgl($p->estimasiSelesai()) }}</td>
                        <td>{{ tgl($p->tgl_selesai_aktual) }}</td>
                        <td>@if ($p->molor_hari)<span class="badge bg-red-50 text-red-700">+{{ $p->molor_hari }} hari</span>@else<span class="badge bg-green-50 text-green-700">Tepat</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-3 text-center text-slate-500">Belum ada mobil selesai pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-staf>

<x-staf title="Master Data" subtitle="Alasan keterlambatan, asuransi rekanan, dan lama standar tiap tahap">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card">
            <h2 class="mb-3 font-bold">Alasan Keterlambatan</h2>
            <form method="POST" action="{{ route('master.alasan') }}" class="mb-3 flex gap-2">
                @csrf
                <input name="nama" class="input" placeholder="Alasan baru" required>
                <button class="btn-primary shrink-0">Tambah</button>
            </form>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($alasans as $a)
                    <li class="flex items-center justify-between py-2 {{ $a->aktif ? '' : 'text-slate-400 line-through' }}">
                        {{ $a->nama }}
                        <form method="POST" action="{{ route('master.alasan.toggle', $a) }}">@csrf @method('PATCH')
                            <button class="text-xs text-brand-700 hover:underline">{{ $a->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card">
            <h2 class="mb-3 font-bold">Asuransi Rekanan</h2>
            <form method="POST" action="{{ route('master.asuransi') }}" class="mb-3 flex gap-2">
                @csrf
                <input name="nama" class="input" placeholder="Nama asuransi" required>
                <button class="btn-primary shrink-0">Tambah</button>
            </form>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($asuransis as $a)<li class="py-2">{{ $a->nama }}</li>@endforeach
            </ul>
        </div>
        <div class="card">
            <h2 class="mb-1 font-bold">Lama Standar Tiap Tahap</h2>
            <p class="mb-3 text-xs text-slate-500">Dipakai tombol "Isi otomatis" saat kepala bengkel mengatur target.</p>
            <form method="POST" action="{{ route('master.tahap') }}" class="space-y-2">
                @csrf @method('PUT')
                @foreach ($tahaps as $t)
                    @continue($t->isSelesai())
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span>{{ $t->urutan }}. {{ $t->nama }} @if ($t->wajib_foto)<span class="badge bg-slate-100">wajib foto</span>@endif</span>
                        <span class="flex items-center gap-1"><input type="number" min="0" max="30" name="default_hari[{{ $t->id }}]" value="{{ $t->default_hari }}" class="input !w-20"> hari</span>
                    </div>
                @endforeach
                <button class="btn-primary">Simpan</button>
            </form>
        </div>
    </div>
</x-staf>

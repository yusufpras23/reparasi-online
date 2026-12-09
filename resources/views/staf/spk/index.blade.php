<x-staf title="Daftar SPK" subtitle="Semua SPK — cari berdasarkan no polisi, no SPK, merk, atau nama customer">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <span></span>
        @if (auth()->user()->bisaKelolaSpk())
            <a href="{{ route('spk.create') }}" class="btn-primary">+ SPK Baru</a>
        @endif
    </div>
    <form class="mb-4 flex flex-col gap-2 sm:flex-row">
        <input name="q" value="{{ $q }}" class="input" placeholder="Cari no polisi, no SPK, nama customer, merk...">
        <select name="status" class="input sm:w-56">
            <option value="aktif" @selected($status === 'aktif')>Masih di bengkel</option>
            @foreach (\App\Models\Perbaikan::STATUS as $k => $v)
                <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
            @endforeach
            <option value="semua" @selected($status === 'semua')>Semua</option>
        </select>
        <button class="btn-secondary">Cari</button>
    </form>

    <div class="space-y-2">
        @forelse ($data as $p)
            <a href="{{ route('spk.show', $p) }}" class="card flex flex-wrap items-center justify-between gap-2 !p-3 hover:shadow {{ $p->isTelat() ? 'ring-2 ring-rose-200' : '' }}">
                <div class="min-w-0">
                    <p class="font-bold tracking-wide">{{ $p->kendaraan->no_polisi }} <span class="font-normal text-slate-500">· SPK {{ $p->no_spk }}</span></p>
                    <p class="truncate text-sm text-slate-500">{{ $p->kendaraan->merk_tipe }} · {{ $p->customer?->nama }} · masuk {{ tgl($p->tgl_masuk) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($p->isTelat())
                        <span class="badge bg-rose-50 text-rose-600">Telat</span>
                    @endif
                    <span class="badge bg-brand-50 text-brand-800">{{ $p->status === 'proses' ? $p->tahap?->nama : $p->status_label }}</span>
                </div>
            </a>
        @empty
            <p class="card text-center text-slate-500">Tidak ada data.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $data->links() }}</div>
</x-staf>

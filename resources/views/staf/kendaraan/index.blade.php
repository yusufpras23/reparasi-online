<x-staf title="Kendaraan" subtitle="Data mobil dan riwayat klaim (TO & SPK) per mobil">
    <form class="mb-4 flex gap-2">
        <input name="q" value="{{ $q }}" class="input" placeholder="Cari no polisi, merk, atau nama pemilik..." autofocus>
        <button class="btn-secondary shrink-0">Cari</button>
    </form>

    <div class="space-y-2">
        @forelse ($data as $k)
            <a href="{{ route('kendaraan.show', $k) }}" class="card flex items-center justify-between gap-3 !p-3 hover:shadow">
                <div class="min-w-0">
                    <p class="font-bold tracking-wide">{{ $k->no_polisi }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $k->merk_tipe }} · {{ $k->customer?->nama ?? '-' }}</p>
                </div>
                <span class="badge shrink-0 bg-slate-100 text-slate-700">{{ $k->perbaikans_count }} klaim</span>
            </a>
        @empty
            <p class="card text-center text-slate-500">Mobil tidak ditemukan.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $data->links() }}</div>
</x-staf>

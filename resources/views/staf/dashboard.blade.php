<x-staf title="Dashboard">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold">Mobil di Bengkel</h1>
        @if (auth()->user()->bisaKelolaSpk())
            <a href="{{ route('spk.create') }}" class="btn-primary">+ SPK Baru</a>
        @endif
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="card"><p class="text-xs text-slate-500">Sedang dikerjakan</p><p class="text-2xl font-black">{{ $ringkas['aktif'] }}</p></div>
        <div class="card {{ $ringkas['telat'] ? 'border-amber-300 bg-amber-50' : '' }}"><p class="text-xs text-slate-500">Telat dari target</p><p class="text-2xl font-black text-amber-700">{{ $ringkas['telat'] }}</p></div>
        <div class="card"><p class="text-xs text-slate-500">Siap diambil</p><p class="text-2xl font-black text-green-700">{{ $ringkas['siap'] }}</p></div>
        <div class="card"><p class="text-xs text-slate-500">Target belum diatur</p><p class="text-2xl font-black text-red-600">{{ $ringkas['belum_target'] }}</p></div>
    </div>

    <div class="-mx-4 overflow-x-auto px-4 pb-2">
        <div class="flex gap-3" style="min-width: max-content">
            @foreach ($kolom as $key => $list)
                @php($nama = $key === 'menunggu' ? 'Menunggu' : $tahaps->firstWhere('id', $key)->nama)
                <section class="w-64 shrink-0 rounded-xl bg-slate-200/60 p-2">
                    <h2 class="mb-2 flex items-center justify-between px-1 text-sm font-bold text-slate-700">
                        {{ $nama }}
                        <span class="badge bg-white text-slate-600">{{ $list->count() }}</span>
                    </h2>
                    <div class="space-y-2">
                        @forelse ($list as $p)
                            @include('partials.kartu-mobil')
                        @empty
                            <p class="px-1 py-3 text-center text-xs text-slate-400">Kosong</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
    <p class="mt-2 text-xs text-slate-500">Geser ke samping untuk melihat semua tahap. Kartu kuning = lewat target tahap atau lewat estimasi selesai.</p>
</x-staf>

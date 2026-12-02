<x-layouts.dasar title="Cek Progres Perbaikan">
    <div class="bg-brand-900 px-4 pb-24 pt-10 text-center text-white">
        <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="mx-auto mb-3 h-24 w-24 rounded-full bg-white shadow-lg ring-4 ring-white/20">
        <h1 class="text-2xl font-bold">Cek Progres Perbaikan Mobil</h1>
        <p class="mt-1 text-brand-100">Auto Look Body Specialist</p>
    </div>
    <div class="mx-auto -mt-16 max-w-md px-4 pb-10">
        <form method="POST" action="{{ route('customer.cari') }}" class="card space-y-4">
            @csrf
            <x-flash />
            <div>
                <label class="label" for="no_polisi">Nomor Polisi</label>
                <input id="no_polisi" name="no_polisi" value="{{ old('no_polisi') }}" class="input uppercase" placeholder="Contoh: B 1377 CZL" required>
            </div>
            <div>
                <label class="label" for="no_spk">Nomor SPK</label>
                <input id="no_spk" name="no_spk" value="{{ old('no_spk') }}" class="input" placeholder="Tertulis di kertas SPK / tanda terima" inputmode="numeric" required>
            </div>
            <button class="btn-primary w-full">Lihat Progres</button>
            <p class="text-center text-xs text-slate-500">Nomor SPK diberikan Service Advisor saat mobil Anda diterima.</p>
        </form>
        <p class="mt-6 text-center text-xs text-slate-400"><a href="{{ route('login') }}" class="hover:underline">Login staf</a></p>
    </div>
</x-layouts.dasar>

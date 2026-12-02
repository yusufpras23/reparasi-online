<x-layouts.dasar title="Cek Progres Perbaikan">
    <div class="relative min-h-screen overflow-hidden bg-[#f4f6fb]">
        <div class="bg-hero absolute inset-x-0 top-0 h-[360px] rounded-b-[40px]"></div>
        <div class="pointer-events-none absolute -top-32 right-0 h-80 w-80 rounded-full bg-indigo-400/30 blur-3xl"></div>

        <div class="relative px-5 pb-28 pt-12 text-center text-white">
            <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="mx-auto mb-4 h-20 w-20 rounded-full bg-white shadow-xl ring-4 ring-white/20">
            <p class="text-sm font-medium text-white/70">Auto Look Body Specialist</p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">Cek Progres Perbaikan Mobil</h1>
        </div>

        <div class="relative mx-auto -mt-16 max-w-md px-5 pb-10">
            <form method="POST" action="{{ route('customer.cari') }}" class="space-y-4 rounded-[28px] bg-white p-6 shadow-[0_20px_60px_-20px_rgba(0,26,93,0.35)]">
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
                <button class="btn-primary w-full !py-3">Lihat Progres</button>
                <p class="text-center text-xs text-slate-500">Nomor SPK diberikan Service Advisor saat mobil Anda diterima.</p>
            </form>
            <p class="mt-6 text-center text-xs text-slate-400"><a href="{{ route('login') }}" class="hover:underline">Login staf</a></p>
        </div>
    </div>
</x-layouts.dasar>

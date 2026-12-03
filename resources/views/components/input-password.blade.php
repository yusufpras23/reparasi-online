{{-- Kolom password dengan tombol mata untuk tampilkan/sembunyikan. --}}
<div x-data="{ lihat: false }" class="relative">
    <input {{ $attributes->merge(['class' => 'input !pr-11']) }} :type="lihat ? 'text' : 'password'" type="password">
    <button type="button" @click="lihat = !lihat" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-slate-700"
            :aria-label="lihat ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
        <x-ikon n="mata" class="h-5 w-5" x-show="! lihat" />
        <x-ikon n="mata-tutup" class="h-5 w-5" x-show="lihat" x-cloak />
    </button>
</div>

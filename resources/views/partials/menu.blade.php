@php
    $u = auth()->user();
    $link = fn ($r) => request()->routeIs($r) ? 'bg-white/15 font-semibold' : 'hover:bg-white/10';
@endphp
<a href="{{ route('dashboard') }}" class="block rounded px-3 py-2 {{ $link('dashboard') }}">Dashboard</a>
<a href="{{ route('spk.index') }}" class="block rounded px-3 py-2 {{ $link('spk.index') }}">Daftar SPK</a>
<a href="{{ route('kendaraan.index') }}" class="block rounded px-3 py-2 {{ $link('kendaraan.*') }}">Kendaraan</a>
@if ($u->bisaKelolaSpk())
    <a href="{{ route('spk.create') }}" class="block rounded px-3 py-2 {{ $link('spk.create') }}">+ SPK Baru</a>
@endif
@if ($u->bisaAturTarget())
    <a href="{{ route('laporan') }}" class="block rounded px-3 py-2 {{ $link('laporan') }}">Laporan</a>
@endif
@if ($u->hasRole('admin'))
    <a href="{{ route('users.index') }}" class="block rounded px-3 py-2 {{ $link('users.*') }}">Pengguna</a>
    <a href="{{ route('master') }}" class="block rounded px-3 py-2 {{ $link('master') }}">Master Data</a>
@endif
<form method="POST" action="{{ route('logout') }}" class="md:ml-2">
    @csrf
    <button class="block w-full rounded px-3 py-2 text-left text-brand-100 hover:bg-white/10">
        Keluar <span class="text-xs">({{ $u->name }})</span>
    </button>
</form>

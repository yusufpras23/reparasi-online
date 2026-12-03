@php
    $u = auth()->user();
    $item = function ($r) {
        return request()->routeIs($r)
            ? 'bg-brand-50 text-brand-700 font-semibold'
            : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900';
    };
@endphp
<a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('dashboard') }}"><x-ikon n="dashboard" /> Dashboard</a>
<a href="{{ route('spk.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item(['spk.index', 'spk.show', 'spk.edit', 'progres.*', 'target.*']) }}"><x-ikon n="spk" /> Daftar SPK</a>
<a href="{{ route('kendaraan.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('kendaraan.*') }}"><x-ikon n="mobil" /> Kendaraan</a>
@if ($u->bisaKelolaSpk())
    <a href="{{ route('spk.create') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('spk.create') }}"><x-ikon n="tambah" /> SPK Baru</a>
@endif
@if ($u->bisaAturTarget())
    <a href="{{ route('laporan') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('laporan') }}"><x-ikon n="laporan" /> Laporan</a>
@endif
@if ($u->hasRole('admin'))
    <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-400">Admin</p>
    <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('users.*') }}"><x-ikon n="pengguna" /> Pengguna</a>
    <a href="{{ route('master') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] {{ $item('master') }}"><x-ikon n="pengaturan" /> Master Data</a>
@endif

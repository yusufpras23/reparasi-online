<x-staf :title="$u->exists ? 'Ubah Pengguna' : 'Tambah Pengguna'">
    <h1 class="mb-4 text-xl font-bold">{{ $u->exists ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h1>
    <form method="POST" action="{{ $u->exists ? route('users.update', $u) : route('users.store') }}" class="card max-w-lg space-y-4">
        @csrf
        @if ($u->exists) @method('PUT') @endif
        <div><label class="label">Nama *</label><input name="name" value="{{ old('name', $u->name) }}" class="input" required></div>
        <div><label class="label">Username (untuk login) *</label><input name="username" value="{{ old('username', $u->username) }}" class="input" autocapitalize="none" required></div>
        <div>
            <label class="label">No HP / WA</label>
            <input name="no_hp" value="{{ old('no_hp', $u->no_hp) }}" class="input" inputmode="tel">
            <p class="mt-1 text-xs text-slate-500">Untuk SA: nomor ini dipakai tombol "Tanya SA lewat WhatsApp" di halaman customer.</p>
        </div>
        <div>
            <label class="label">Peran *</label>
            <select name="role" class="input" @disabled($u->id === auth()->id())>
                @foreach (\App\Models\User::ROLES as $k => $v)
                    <option value="{{ $k }}" @selected(old('role', $u->role) === $k)>{{ $v }}</option>
                @endforeach
            </select>
            @if ($u->id === auth()->id())<input type="hidden" name="role" value="{{ $u->role }}">@endif
        </div>
        <div>
            <label class="label">Password {{ $u->exists ? '(kosongkan bila tidak diganti)' : '*' }}</label>
            <input type="password" name="password" class="input" autocomplete="new-password" @required(! $u->exists)>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $u->aktif))> Aktif (boleh login)</label>
        <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('users.index') }}" class="btn-secondary">Batal</a></div>
    </form>
</x-staf>

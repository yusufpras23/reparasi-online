<x-staf title="Pengguna" subtitle="Akun staf yang bisa login dan perannya">
    <div class="mb-4 flex items-center justify-between">
        <span></span>
        <a href="{{ route('users.create') }}" class="btn-primary">+ Tambah</a>
    </div>
    <div class="card overflow-x-auto !p-0">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500">
                <tr><th class="px-4 py-2">Nama</th><th>Username</th><th>Peran</th><th>No HP</th><th>Status</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr class="{{ $u->aktif ? '' : 'text-slate-400' }}">
                        <td class="px-4 py-2 font-medium">{{ $u->name }}</td>
                        <td>{{ $u->username }}</td>
                        <td>{{ $u->role_label }}</td>
                        <td>{{ $u->no_hp ?? '-' }}</td>
                        <td>{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="pr-4 text-right"><a href="{{ route('users.edit', $u) }}" class="text-brand-700 hover:underline">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-staf>

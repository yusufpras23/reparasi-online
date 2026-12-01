{{-- Editor daftar kerusakan per panel. Variabel: $kerusakanAwal (collection), $sumberBaru (string) --}}
<div x-data="{ rows: @js($kerusakanAwal->values()), tambah() { this.rows.push({ panel: '', tindakan: 'perbaiki', sumber: @js($sumberBaru), keterangan: '' }) } }">
    <template x-for="(r, i) in rows" :key="i">
        <div class="mb-2 grid grid-cols-12 items-start gap-2 rounded-lg border border-slate-200 p-2">
            <div class="col-span-12 sm:col-span-5">
                <input :name="`kerusakan[${i}][panel]`" x-model="r.panel" class="input" placeholder="Panel, mis. Bumper Depan" list="daftar-panel" required>
            </div>
            <div class="col-span-5 sm:col-span-2">
                <select :name="`kerusakan[${i}][tindakan]`" x-model="r.tindakan" class="input">
                    <option value="perbaiki">Perbaiki</option>
                    <option value="ganti">Ganti</option>
                </select>
            </div>
            <div class="col-span-7 sm:col-span-4">
                <input :name="`kerusakan[${i}][keterangan]`" x-model="r.keterangan" class="input" placeholder="Keterangan (opsional)">
            </div>
            <input type="hidden" :name="`kerusakan[${i}][sumber]`" :value="r.sumber">
            <div class="col-span-12 flex items-center justify-between sm:col-span-1 sm:justify-end">
                <span class="text-xs text-slate-400 sm:hidden" x-text="'Dari: ' + ({to:'TO', sa:'SA', kepala_bengkel:'Kepala Bengkel'}[r.sumber] ?? r.sumber)"></span>
                <button type="button" @click="rows.splice(i, 1)" class="rounded p-2 text-red-600 hover:bg-red-50" title="Hapus">&times;</button>
            </div>
        </div>
    </template>
    <p x-show="rows.length === 0" class="mb-2 text-sm text-slate-500">Belum ada kerusakan.</p>
    <button type="button" @click="tambah()" class="btn-secondary">+ Tambah panel</button>
    <datalist id="daftar-panel">
        @foreach (['Bumper Depan', 'Bumper Belakang', 'Kap Mesin', 'Fender Depan Kiri', 'Fender Depan Kanan', 'Pintu Depan Kiri', 'Pintu Depan Kanan',
            'Pintu Belakang Kiri', 'Pintu Belakang Kanan', 'Quarter Panel Kiri', 'Quarter Panel Kanan', 'Pintu Bagasi', 'Roof', 'Spion Kiri', 'Spion Kanan',
            'Grill Depan', 'Lampu Depan Kiri', 'Lampu Depan Kanan', 'Stop Lamp Kiri', 'Stop Lamp Kanan', 'Kaca Depan', 'Kaca Pintu', 'Spoiler', 'Handle Pintu',
            'Panel Bawah', 'Velg'] as $panel)
            <option value="{{ $panel }}">
        @endforeach
    </datalist>
</div>

@php
    $edit = $p->exists;
    $k = $p->kendaraan;
    $c = $p->customer;
    $v = fn ($field, $default = null) => old($field, $default);
    $d = fn ($date) => $date?->format('Y-m-d');
@endphp
<x-staf :title="$edit ? 'Ubah SPK' : 'SPK Baru'">
    <h1 class="mb-4 text-xl font-bold">{{ $edit ? 'Ubah SPK '.$p->no_spk : 'Buat SPK Baru' }}</h1>

    <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('spk.update', $p) : route('spk.store') }}"
          x-data="{
              jenis: @js($v('jenis_pengerjaan', $p->jenis_pengerjaan)),
              nopol: @js($v('no_polisi', $k?->no_polisi)),
              info: '',
              async cari() {
                  if (!this.nopol || {{ $edit ? 'true' : 'false' }}) return;
                  const r = await fetch(@js(route('kendaraan.cari')) + '?no_polisi=' + encodeURIComponent(this.nopol), { headers: { Accept: 'application/json' } });
                  const data = await r.json();
                  if (!data) { this.info = 'Mobil baru, silakan isi datanya.'; return; }
                  this.info = 'Data mobil lama ditemukan dan sudah diisi otomatis.';
                  for (const f of ['merk_tipe', 'tahun', 'warna', 'no_rangka', 'no_mesin']) if (data[f]) this.$refs[f].value = data[f];
                  if (data.customer) {
                      this.$refs.nama_customer.value = data.customer.nama ?? '';
                      this.$refs.no_hp.value = data.customer.no_hp ?? '';
                      this.$refs.alamat.value = data.customer.alamat ?? '';
                  }
              }
          }" class="space-y-4">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="card space-y-4">
            <h2 class="font-bold">1. Jenis Pengerjaan</h2>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\App\Models\Perbaikan::JENIS as $key => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border p-3" :class="jenis === '{{ $key }}' ? 'border-brand-600 bg-brand-50' : 'border-slate-300'">
                        <input type="radio" name="jenis_pengerjaan" value="{{ $key }}" x-model="jenis"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="font-bold">2. Data Mobil & Customer</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">No. Polisi *</label>
                    <input name="no_polisi" x-model="nopol" @change="cari()" class="input uppercase" placeholder="B 1377 CZL" required>
                    <p x-show="info" x-text="info" class="mt-1 text-xs text-brand-700"></p>
                </div>
                <div><label class="label">Merk / Tipe *</label><input name="merk_tipe" x-ref="merk_tipe" value="{{ $v('merk_tipe', $k?->merk_tipe) }}" class="input" placeholder="Honda HRV RU1 1.5 E CVT" required></div>
                <div><label class="label">Tahun</label><input name="tahun" x-ref="tahun" value="{{ $v('tahun', $k?->tahun) }}" class="input" inputmode="numeric" maxlength="4"></div>
                <div><label class="label">Warna</label><input name="warna" x-ref="warna" value="{{ $v('warna', $k?->warna) }}" class="input"></div>
                <div><label class="label">No. Rangka</label><input name="no_rangka" x-ref="no_rangka" value="{{ $v('no_rangka', $k?->no_rangka) }}" class="input uppercase"></div>
                <div><label class="label">No. Mesin</label><input name="no_mesin" x-ref="no_mesin" value="{{ $v('no_mesin', $k?->no_mesin) }}" class="input uppercase"></div>
                <div><label class="label">Nama Customer / Pemilik *</label><input name="nama_customer" x-ref="nama_customer" value="{{ $v('nama_customer', $c?->nama) }}" class="input" required></div>
                <div><label class="label">No. HP / WA Customer</label><input name="no_hp" x-ref="no_hp" value="{{ $v('no_hp', $c?->no_hp) }}" class="input" inputmode="tel" placeholder="08xxxxxxxxxx"></div>
                <div class="sm:col-span-2"><label class="label">Alamat</label><textarea name="alamat" x-ref="alamat" rows="2" class="input">{{ $v('alamat', $c?->alamat) }}</textarea></div>
            </div>
        </div>

        <div class="card space-y-4" x-show="jenis === 'asuransi'" x-cloak
             x-data="{
                 tos: @js($toAwal),
                 baru() { return { id: null, jenis_asuransi_id: @js($asuransis->count() === 1 ? $asuransis->first()->id : ''), no_to: '', no_lks: '', surveyor: '', cabang: '', nilai_or: '', tgl_survey: '', tgl_terbit: '', berlaku_sampai: '' } },
                 init() { if (this.tos.length === 0) this.tos.push(this.baru()) }
             }">
            <div>
                <h2 class="font-bold">3. Taksasi Order (TO) dari Asuransi</h2>
                <p class="text-sm text-slate-500">Bila ada TO tambahan (mis. kerusakan tambahan disetujui asuransi), klik "+ Tambah TO".</p>
            </div>
            <template x-for="(t, i) in tos" :key="i">
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="font-semibold" x-text="i === 0 ? 'TO 1' : 'TO ' + (i + 1) + ' (tambahan)'"></span>
                        <button type="button" x-show="tos.length > 1" @click="tos.splice(i, 1)" class="text-sm text-red-600 hover:underline">Hapus TO ini</button>
                    </div>
                    <input type="hidden" :name="`to[${i}][id]`" :value="t.id ?? ''">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label">Asuransi *</label>
                            <select :name="`to[${i}][jenis_asuransi_id]`" x-model="t.jenis_asuransi_id" class="input" :required="jenis === 'asuransi'">
                                <option value="">- pilih -</option>
                                @foreach ($asuransis as $a)
                                    <option value="{{ $a->id }}">{{ $a->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="label">No. TO *</label><input :name="`to[${i}][no_to]`" x-model="t.no_to" class="input" :required="jenis === 'asuransi'"></div>
                        <div><label class="label">No. LKS</label><input :name="`to[${i}][no_lks]`" x-model="t.no_lks" class="input"></div>
                        <div><label class="label">Surveyor</label><input :name="`to[${i}][surveyor]`" x-model="t.surveyor" class="input"></div>
                        <div><label class="label">Cabang</label><input :name="`to[${i}][cabang]`" x-model="t.cabang" class="input"></div>
                        <div><label class="label">OR / Risiko Sendiri (Rp)</label><input type="number" min="0" step="1000" :name="`to[${i}][nilai_or]`" x-model="t.nilai_or" class="input"></div>
                        <div><label class="label">Tgl Survey</label><input type="date" :name="`to[${i}][tgl_survey]`" x-model="t.tgl_survey" class="input"></div>
                        <div><label class="label">Tgl Terbit TO</label><input type="date" :name="`to[${i}][tgl_terbit]`" x-model="t.tgl_terbit" class="input"></div>
                        <div><label class="label">TO Berlaku Sampai</label><input type="date" :name="`to[${i}][berlaku_sampai]`" x-model="t.berlaku_sampai" class="input"></div>
                    </div>
                </div>
            </template>
            <button type="button" @click="tos.push(baru())" class="btn-secondary">+ Tambah TO</button>
        </div>

        <div class="card space-y-4">
            <h2 class="font-bold"><span x-text="jenis === 'asuransi' ? '4' : '3'"></span>. SPK & Estimasi Awal</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">No. SPK *</label><input name="no_spk" value="{{ $v('no_spk', $p->no_spk) }}" class="input" required></div>
                <div><label class="label">Tanggal Masuk *</label><input type="date" name="tgl_masuk" value="{{ $v('tgl_masuk', $d($p->tgl_masuk)) }}" class="input" required></div>
                <div>
                    <label class="label">Service Advisor</label>
                    <select name="sa_id" class="input">
                        <option value="">- pilih -</option>
                        @foreach ($sas as $s)
                            <option value="{{ $s->id }}" @selected($v('sa_id', $p->sa_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label">Estimasi Selesai (perkiraan SA)</label><input type="date" name="estimasi_selesai_awal" value="{{ $v('estimasi_selesai_awal', $d($p->estimasi_selesai_awal)) }}" class="input"></div>
                <div x-show="jenis === 'umum'" x-cloak>
                    <label class="label">Estimasi Biaya (Rp)</label>
                    <input type="number" min="0" step="1000" name="estimasi_biaya" value="{{ $v('estimasi_biaya', $p->estimasi_biaya) }}" class="input">
                    <p class="mt-1 text-xs text-slate-500">Customer bisa menyetujui lewat halaman cek progres.</p>
                </div>
                <div class="sm:col-span-2"><label class="label">Catatan internal</label><textarea name="catatan" rows="2" class="input">{{ $v('catatan', $p->catatan) }}</textarea></div>
            </div>
        </div>

        <div class="card space-y-3">
            <h2 class="font-bold">Kerusakan per Panel</h2>
            <p class="text-sm text-slate-500" x-text="jenis === 'asuransi' ? 'Salin dari Taksasi Order. Kepala bengkel bisa merevisi nanti.' : 'Diisi SA sesuai hasil cek kerusakan.'"></p>
            @include('partials.kerusakan-editor', ['sumberBaru' => auth()->user()->role === 'kepala_bengkel' ? 'kepala_bengkel' : ($p->jenis_pengerjaan === 'asuransi' ? 'to' : 'sa')])
        </div>

        @unless ($edit)
            <div class="card space-y-2">
                <h2 class="font-bold">Foto Serah Terima (opsional)</h2>
                <p class="text-sm text-slate-500">Foto kondisi mobil saat diterima. Bisa pilih beberapa sekaligus.</p>
                <input type="file" name="foto_serah_terima[]" accept="image/*" multiple class="block w-full text-sm">
            </div>
        @endunless

        <div class="flex gap-2">
            <button class="btn-primary">{{ $edit ? 'Simpan Perubahan' : 'Simpan SPK' }}</button>
            <a href="{{ $edit ? route('spk.show', $p) : route('dashboard') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</x-staf>

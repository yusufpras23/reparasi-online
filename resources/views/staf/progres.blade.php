@php
    $tt = $p->targetUntuk($p->tahap_id);
@endphp
<x-staf title="Update Tahap" :subtitle="$p->kendaraan->no_polisi.' · SPK '.$p->no_spk">
    <a href="{{ route('spk.show', $p) }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke SPK</a>
    <p class="mb-4 mt-1 text-sm text-slate-500">Sekarang: <b>{{ $p->tahap?->nama ?? 'Belum mulai' }}</b>
        @if ($tt?->target_selesai) · target {{ tgl($tt->target_selesai) }} @endif
    </p>

    <form method="POST" action="{{ route('progres.tahap', $p) }}" enctype="multipart/form-data" class="max-w-xl space-y-4"
          x-data="{ jumlah: 0 }">
        @csrf
        @if ($grup->count() > 1)
            <div class="flex items-start gap-3 rounded-2xl bg-brand-50 p-4 text-sm text-brand-900">
                <x-ikon n="spk" class="h-5 w-5 shrink-0 text-brand-600" />
                <span>Mobil ini punya <b>{{ $grup->count() }} SPK</b> yang dikerjakan bersama: <b>{{ $grup->pluck('no_spk')->map(fn ($n) => 'SPK '.$n)->join(', ', ' & ') }}</b>. Update ini otomatis berlaku untuk semua SPK tersebut.</span>
            </div>
        @endif
        <div class="card space-y-4">
            <div>
                <label class="label">Pindah ke tahap</label>
                <select name="tahap_id" class="input text-base font-semibold">
                    @foreach ($tahaps as $t)
                        @continue($t->id === $p->tahap_id)
                        <option value="{{ $t->id }}" @selected(old('tahap_id', $tujuan?->id) == $t->id)>{{ $t->urutan }}. {{ $t->nama }}</option>
                    @endforeach
                </select>
            </div>

            @if ($telat)
                <div class="space-y-3 rounded-lg border border-amber-300 bg-amber-50 p-3">
                    <p class="text-sm font-semibold text-amber-800">Tahap {{ $p->tahap->nama }} sudah lewat target ({{ tgl($tt->target_selesai) }}). Wajib pilih alasan.</p>
                    <div>
                        <label class="label">Alasan keterlambatan *</label>
                        <select name="alasan_keterlambatan_id" class="input" required>
                            <option value="">- pilih alasan -</option>
                            @foreach ($alasans as $a)
                                <option value="{{ $a->id }}" @selected(old('alasan_keterlambatan_id') == $a->id)>{{ $a->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Keterangan tambahan</label>
                        <input name="keterangan_terlambat" value="{{ old('keterangan_terlambat') }}" class="input" placeholder="Opsional">
                    </div>
                </div>
            @endif

            @if ($fotoKurang)
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                    Untuk menyelesaikan tahap {{ $p->tahap->nama }}, wajib ada foto:
                    <b>{{ collect($fotoKurang)->map(fn ($j) => \App\Models\Foto::JENIS[$j])->join(', ') }}</b>.
                    Upload di bawah ini.
                </div>
            @endif

            <div>
                <label class="label">Foto {{ $fotoKurang ? '*' : '(opsional)' }}</label>
                <template x-for="i in jumlah" :key="i">
                    <div class="mb-2 grid grid-cols-5 gap-2">
                        <input type="file" :name="`foto[${i - 1}]`" accept="image/*" capture="environment" class="col-span-3 text-sm" required>
                        <select :name="`foto_jenis[${i - 1}]`" class="input col-span-2">
                            @foreach (\App\Models\Foto::JENIS as $k => $v)
                                <option value="{{ $k }}" @selected($k === ($fotoKurang[0] ?? ($p->tahap?->kode === 'dempul' ? 'dempul' : ($p->tahap?->kode === 'finishing' ? 'finishing' : 'lainnya'))))>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </template>
                <button type="button" @click="jumlah++" class="btn-secondary">+ Tambah foto</button>
            </div>

            <div>
                <label class="label">Catatan untuk customer (opsional)</label>
                <textarea name="catatan_customer" rows="2" class="input" placeholder="Kosongkan untuk pesan otomatis, mis. 'Mobil masuk tahap Cat.'">{{ old('catatan_customer') }}</textarea>
            </div>
        </div>
        <button class="btn-primary w-full !py-4 text-base">Simpan Update</button>
    </form>
</x-staf>

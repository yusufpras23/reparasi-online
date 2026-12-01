<x-staf title="Atur Target">
    <a href="{{ route('spk.show', $p) }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke SPK</a>
    <h1 class="mb-1 mt-1 text-xl font-bold">Cek Ulang & Atur Target · {{ $p->kendaraan->no_polisi }}</h1>
    <p class="mb-4 text-sm text-slate-500">Masuk {{ tgl($p->tgl_masuk) }} · estimasi awal SA: {{ tgl($p->estimasi_selesai_awal) }}</p>

    <form method="POST" action="{{ route('target.update', $p) }}" class="space-y-4"
          x-data="{
              final: @js(old('estimasi_selesai_final', $p->estimasi_selesai_final?->format('Y-m-d') ?? $p->estimasi_selesai_awal?->format('Y-m-d'))),
              hari: @js($tahaps->reject->isSelesai()->mapWithKeys(fn ($t) => [$t->id => $t->default_hari])),
              isiOtomatis() {
                  let d = new Date(@js($p->tgl_masuk->format('Y-m-d')) + 'T12:00:00');
                  let last = null;
                  for (const [id, h] of Object.entries(this.hari)) {
                      d.setDate(d.getDate() + Number(h));
                      last = d.toISOString().slice(0, 10);
                      this.$refs['t' + id].value = last;
                  }
                  this.final = last;
              }
          }">
        @csrf @method('PUT')

        <div class="card space-y-3">
            <h2 class="font-bold">1. Revisi Kerusakan</h2>
            <p class="text-sm text-slate-500">Tambah/hapus/ubah panel bila hasil cek ulang berbeda dari TO atau catatan SA.</p>
            @include('partials.kerusakan-editor', ['sumberBaru' => 'kepala_bengkel'])
        </div>

        <div class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">2. Target Selesai per Tahap</h2>
                <button type="button" @click="isiOtomatis()" class="btn-secondary">Isi otomatis dari tgl masuk</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($tahaps as $t)
                    @continue($t->isSelesai())
                    @php($tt = $p->targetUntuk($t))
                    <div>
                        <label class="label">{{ $t->urutan }}. {{ $t->nama }} <span class="font-normal text-slate-400">(standar {{ $t->default_hari }} hari)</span></label>
                        <input type="date" name="target[{{ $t->id }}]" x-ref="t{{ $t->id }}" value="{{ old('target.'.$t->id, $tt?->target_selesai?->format('Y-m-d')) }}" class="input">
                        @if ($tt?->selesai_at)<p class="mt-1 text-xs text-green-700">Sudah selesai {{ tgl($tt->selesai_at, true) }}</p>@endif
                    </div>
                @endforeach
            </div>
            <div class="rounded-lg bg-brand-50 p-3">
                <label class="label">Estimasi Selesai Final (= target tahap Selesai) *</label>
                <input type="date" name="estimasi_selesai_final" x-model="final" class="input sm:w-60" required>
                <p class="mt-1 text-xs text-slate-500">Tanggal ini yang tampil ke customer sebagai estimasi selesai.</p>
            </div>
            <div>
                <label class="label">Catatan untuk customer (opsional)</label>
                <input name="catatan_customer" class="input" placeholder="Kosongkan untuk pesan otomatis">
            </div>
        </div>
        <button class="btn-primary">Simpan Target</button>
    </form>
</x-staf>

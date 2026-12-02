<?php

namespace App\Http\Controllers;

use App\Models\AlasanKeterlambatan;
use App\Models\Foto;
use App\Models\Perbaikan;
use App\Models\Tahap;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Update progres oleh siapa pun yang login: pindah tahap, catatan, foto.
 * Semua tercatat siapa & kapan di log_progres / fotos.
 */
class ProgresController extends Controller
{
    /** Tahap yang wajib foto saat diselesaikan => jenis foto yang diminta. */
    private const FOTO_WAJIB = ['dempul' => 'dempul', 'finishing' => 'finishing'];

    public function formTahap(Request $request, Perbaikan $perbaikan)
    {
        abort_if($perbaikan->status === 'keluar', 404);
        $perbaikan->load(['kendaraan', 'tahap', 'targetTahaps', 'kerusakans', 'fotos']);
        $tujuan = Tahap::find($request->query('ke')) ?? $perbaikan->tahapBerikutnya();
        $grup = $this->grup($perbaikan);

        return view('staf.progres', [
            'p' => $perbaikan,
            'tahaps' => Tahap::urut(),
            'tujuan' => $tujuan,
            'alasans' => AlasanKeterlambatan::where('aktif', true)->orderBy('nama')->get(),
            'grup' => $grup,
            'telat' => $grup->contains(fn ($x) => $x->isTahapTelat()),
            'fotoKurang' => $this->fotoKurang($grup, []),
        ]);
    }

    public function pindahTahap(Request $request, Perbaikan $perbaikan)
    {
        abort_if($perbaikan->status === 'keluar', 422, 'Mobil sudah keluar.');
        $perbaikan->load(['tahap', 'targetTahaps', 'kerusakans', 'fotos']);
        // Semua SPK mobil ini yang dikerjakan bersama ikut pindah tahap.
        $grup = $this->grup($perbaikan);
        $telat = $grup->contains(fn ($x) => $x->isTahapTelat());

        $data = $request->validate([
            'tahap_id' => 'required|exists:tahaps,id',
            'catatan_customer' => 'nullable|string|max:1000',
            'alasan_keterlambatan_id' => [$telat ? 'required' : 'nullable', 'exists:alasan_keterlambatans,id'],
            'keterangan_terlambat' => 'nullable|string|max:255',
            'foto' => 'nullable|array|max:10',
            'foto.*' => 'image|max:8192',
            'foto_jenis' => 'nullable|array',
            'foto_jenis.*' => 'in:'.implode(',', array_keys(Foto::JENIS)),
        ], [
            'alasan_keterlambatan_id.required' => 'Tahap ini sudah lewat target. Pilih alasan keterlambatan dulu.',
        ], ['foto.*' => 'foto']);

        $tujuan = Tahap::findOrFail($data['tahap_id']);
        abort_if($tujuan->id === $perbaikan->tahap_id, 422, 'Mobil sudah di tahap ini.');

        // Foto wajib (dempul, finishing, part diganti) dicek terhadap foto lama + yang baru diupload.
        $jenisBaru = [];
        foreach ($request->file('foto', []) as $i => $f) {
            $jenisBaru[] = $data['foto_jenis'][$i] ?? $this->jenisFotoDefault($perbaikan);
        }
        if ($kurang = $this->fotoKurang($grup, $jenisBaru)) {
            throw ValidationException::withMessages([
                'foto' => 'Foto wajib belum ada: '.implode(', ', array_map(fn ($j) => Foto::JENIS[$j], $kurang)).'.',
            ]);
        }

        DB::transaction(function () use ($perbaikan, $grup, $tujuan, $data, $request, $jenisBaru) {
            $now = now();

            // Foto disimpan sekali, dicatat di setiap SPK mobil ini.
            foreach ($request->file('foto', []) as $i => $file) {
                $path = $file->store("foto/{$perbaikan->id}", 'public');
                foreach ($grup as $p) {
                    $p->fotos()->create([
                        'user_id' => auth()->id(),
                        'tahap_id' => $p->tahap_id,
                        'jenis' => $jenisBaru[$i],
                        'path' => $path,
                    ]);
                }
            }

            $catatan = $data['catatan_customer'] ?? null;
            if (! $catatan) {
                $catatan = $tujuan->isSelesai()
                    ? 'Perbaikan selesai. Mobil siap diambil, silakan hubungi SA kami.'
                    : "Mobil masuk tahap {$tujuan->nama}.";
            }

            foreach ($grup as $p) {
                if ($p->tahap_id === $tujuan->id && $p->status !== 'menunggu') {
                    continue; // SPK ini sudah di tahap tujuan
                }
                $p->loadMissing(['tahap', 'targetTahaps']);

                // Tutup tahap lama.
                if ($p->tahap) {
                    $p->targetUntuk($p->tahap)?->update(['selesai_at' => $now]);
                }

                // Bila mundur (mis. ada tambahan kerusakan), tahap-tahap sesudah tujuan dibuka ulang.
                foreach ($p->targetTahaps as $tt) {
                    $urut = Tahap::urut()->firstWhere('id', $tt->tahap_id)->urutan;
                    if ($urut > $tujuan->urutan && $tt->mulai_at) {
                        $tt->update(['mulai_at' => null, 'selesai_at' => null]);
                    }
                }

                $p->targetUntuk($tujuan)->update([
                    'mulai_at' => $now,
                    'selesai_at' => $tujuan->isSelesai() ? $now : null,
                ]);

                $p->update([
                    'tahap_id' => $tujuan->id,
                    'status' => $tujuan->isSelesai() ? 'selesai' : 'proses',
                ]);

                $p->logs()->create([
                    'user_id' => auth()->id(),
                    'tahap_id' => $tujuan->id,
                    'aksi' => 'pindah_tahap',
                    'catatan_customer' => $catatan,
                    'alasan_keterlambatan_id' => $data['alasan_keterlambatan_id'] ?? null,
                    'keterangan_terlambat' => $data['keterangan_terlambat'] ?? null,
                ]);
            }
        });

        $ket = $grup->count() > 1 ? ' untuk SPK '.$grup->pluck('no_spk')->join(', ', ' & ') : '';

        return redirect()->route('spk.show', $perbaikan)->with('ok', "Tahap diperbarui ke {$tujuan->nama}{$ket}.");
    }

    public function catatan(Request $request, Perbaikan $perbaikan)
    {
        $data = $request->validate([
            'catatan_customer' => 'required|string|max:1000',
            'alasan_keterlambatan_id' => 'nullable|exists:alasan_keterlambatans,id',
            'keterangan_terlambat' => 'nullable|string|max:255',
        ], [], ['catatan_customer' => 'catatan']);

        foreach ($this->grup($perbaikan) as $p) {
            $p->logs()->create([...$data, 'user_id' => auth()->id(), 'tahap_id' => $p->tahap_id, 'aksi' => 'catatan']);
        }

        return back()->with('ok', 'Catatan untuk customer tersimpan.');
    }

    public function foto(Request $request, Perbaikan $perbaikan)
    {
        $data = $request->validate([
            'foto' => 'required|array|max:10',
            'foto.*' => 'image|max:8192',
            'jenis' => 'required|in:'.implode(',', array_keys(Foto::JENIS)),
            'keterangan' => 'nullable|string|max:255',
        ], [], ['foto.*' => 'foto']);

        $grup = $this->grup($perbaikan);
        foreach ($request->file('foto') as $file) {
            $path = $file->store("foto/{$perbaikan->id}", 'public');
            foreach ($grup as $p) {
                $p->fotos()->create([
                    'user_id' => auth()->id(),
                    'tahap_id' => $p->tahap_id,
                    'jenis' => $data['jenis'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'path' => $path,
                ]);
            }
        }

        return back()->with('ok', count($request->file('foto')).' foto berhasil diupload.');
    }

    public function hapusFoto(Request $request, Foto $foto)
    {
        // Yang mengupload, atau admin/kepala bengkel/SA, boleh menghapus.
        abort_unless($foto->user_id === auth()->id() || auth()->user()->bisaKelolaSpk(), 403);
        // Foto yang sama tercatat di semua SPK mobil ini: hapus semuanya.
        Foto::where('path', $foto->path)->delete();
        Storage::disk('public')->delete($foto->path);

        return back()->with('ok', 'Foto dihapus.');
    }

    // ---------------------------------------------------------------

    /** SPK-SPK mobil ini yang dikerjakan bersama (belum keluar), dengan relasi yang dibutuhkan. */
    private function grup(Perbaikan $perbaikan): Collection
    {
        $grup = $perbaikan->bareng()->where('status', '!=', 'keluar')->values();
        $grup->each->loadMissing(['tahap', 'targetTahaps', 'kerusakans', 'fotos']);

        return $grup;
    }

    private function jenisFotoDefault(Perbaikan $p): string
    {
        return self::FOTO_WAJIB[$p->tahap?->kode] ?? 'lainnya';
    }

    /**
     * Jenis foto wajib yang masih kurang untuk menutup tahap sekarang.
     *
     * @param  array<string>  $jenisBaru  jenis foto yang ikut diupload sekarang
     * @return array<string>
     */
    private function fotoKurang(Collection $grup, array $jenisBaru): array
    {
        $p = $grup->first();
        $kode = $p->tahap?->kode;
        if (! $kode || ! $p->tahap->wajib_foto) {
            return [];
        }
        // Foto berlaku untuk semua SPK mobil ini, jadi dicek gabungan.
        $ada = $grup->flatMap(fn ($x) => $x->fotos->pluck('jenis'))->merge($jenisBaru)->unique();
        $wajib = [self::FOTO_WAJIB[$kode] ?? 'lainnya'];
        if ($kode === 'finishing' && $grup->contains(fn ($x) => $x->kerusakans->where('tindakan', 'ganti')->isNotEmpty())) {
            $wajib[] = 'part_diganti';
        }

        return array_values(array_diff($wajib, $ada->all()));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AlasanKeterlambatan;
use App\Models\Foto;
use App\Models\Perbaikan;
use App\Models\Tahap;
use Illuminate\Http\Request;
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

        return view('staf.progres', [
            'p' => $perbaikan,
            'tahaps' => Tahap::urut(),
            'tujuan' => $tujuan,
            'alasans' => AlasanKeterlambatan::where('aktif', true)->orderBy('nama')->get(),
            'telat' => $perbaikan->isTahapTelat(),
            'fotoKurang' => $this->fotoKurang($perbaikan, []),
        ]);
    }

    public function pindahTahap(Request $request, Perbaikan $perbaikan)
    {
        abort_if($perbaikan->status === 'keluar', 422, 'Mobil sudah keluar.');
        $perbaikan->load(['tahap', 'targetTahaps', 'kerusakans', 'fotos']);
        $telat = $perbaikan->isTahapTelat();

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
        if ($kurang = $this->fotoKurang($perbaikan, $jenisBaru)) {
            throw ValidationException::withMessages([
                'foto' => 'Foto wajib belum ada: '.implode(', ', array_map(fn ($j) => Foto::JENIS[$j], $kurang)).'.',
            ]);
        }

        DB::transaction(function () use ($perbaikan, $tujuan, $data, $request, $jenisBaru) {
            $now = now();
            $tahapLama = $perbaikan->tahap;

            foreach ($request->file('foto', []) as $i => $file) {
                $perbaikan->fotos()->create([
                    'user_id' => auth()->id(),
                    'tahap_id' => $tahapLama?->id,
                    'jenis' => $jenisBaru[$i],
                    'path' => $file->store("foto/{$perbaikan->id}", 'public'),
                ]);
            }

            // Tutup tahap lama.
            if ($tahapLama) {
                $perbaikan->targetUntuk($tahapLama)?->update(['selesai_at' => $now]);
            }

            // Bila mundur (mis. ada tambahan kerusakan), tahap-tahap sesudah tujuan dibuka ulang.
            foreach ($perbaikan->targetTahaps as $tt) {
                $urut = Tahap::urut()->firstWhere('id', $tt->tahap_id)->urutan;
                if ($urut > $tujuan->urutan && $tt->mulai_at) {
                    $tt->update(['mulai_at' => null, 'selesai_at' => null]);
                }
            }

            $target = $perbaikan->targetUntuk($tujuan);
            $target->update([
                'mulai_at' => $now,
                'selesai_at' => $tujuan->isSelesai() ? $now : null,
            ]);

            $perbaikan->update([
                'tahap_id' => $tujuan->id,
                'status' => $tujuan->isSelesai() ? 'selesai' : 'proses',
            ]);

            $catatan = $data['catatan_customer'] ?? null;
            if (! $catatan) {
                $catatan = $tujuan->isSelesai()
                    ? 'Perbaikan selesai. Mobil siap diambil, silakan hubungi SA kami.'
                    : "Mobil masuk tahap {$tujuan->nama}.";
            }

            $perbaikan->logs()->create([
                'user_id' => auth()->id(),
                'tahap_id' => $tujuan->id,
                'aksi' => 'pindah_tahap',
                'catatan_customer' => $catatan,
                'alasan_keterlambatan_id' => $data['alasan_keterlambatan_id'] ?? null,
                'keterangan_terlambat' => $data['keterangan_terlambat'] ?? null,
            ]);
        });

        return redirect()->route('spk.show', $perbaikan)->with('ok', "Tahap diperbarui ke {$tujuan->nama}.");
    }

    public function catatan(Request $request, Perbaikan $perbaikan)
    {
        $data = $request->validate([
            'catatan_customer' => 'required|string|max:1000',
            'alasan_keterlambatan_id' => 'nullable|exists:alasan_keterlambatans,id',
            'keterangan_terlambat' => 'nullable|string|max:255',
        ], [], ['catatan_customer' => 'catatan']);

        $perbaikan->logs()->create([...$data, 'user_id' => auth()->id(), 'tahap_id' => $perbaikan->tahap_id, 'aksi' => 'catatan']);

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

        foreach ($request->file('foto') as $file) {
            $perbaikan->fotos()->create([
                'user_id' => auth()->id(),
                'tahap_id' => $perbaikan->tahap_id,
                'jenis' => $data['jenis'],
                'keterangan' => $data['keterangan'] ?? null,
                'path' => $file->store("foto/{$perbaikan->id}", 'public'),
            ]);
        }

        return back()->with('ok', count($request->file('foto')).' foto berhasil diupload.');
    }

    public function hapusFoto(Request $request, Foto $foto)
    {
        // Yang mengupload, atau admin/kepala bengkel/SA, boleh menghapus.
        abort_unless($foto->user_id === auth()->id() || auth()->user()->bisaKelolaSpk(), 403);
        Storage::disk('public')->delete($foto->path);
        $foto->delete();

        return back()->with('ok', 'Foto dihapus.');
    }

    // ---------------------------------------------------------------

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
    private function fotoKurang(Perbaikan $p, array $jenisBaru): array
    {
        $kode = $p->tahap?->kode;
        if (! $kode || ! $p->tahap->wajib_foto) {
            return [];
        }
        $ada = $p->fotos->pluck('jenis')->merge($jenisBaru)->unique();
        $wajib = [self::FOTO_WAJIB[$kode] ?? 'lainnya'];
        if ($kode === 'finishing' && $p->kerusakans->where('tindakan', 'ganti')->isNotEmpty()) {
            $wajib[] = 'part_diganti';
        }

        return array_values(array_diff($wajib, $ada->all()));
    }
}

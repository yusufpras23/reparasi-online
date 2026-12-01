<?php

namespace App\Http\Controllers;

use App\Models\Perbaikan;
use App\Models\Tahap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kepala bengkel: cek ulang kerusakan, tetapkan estimasi final & target tanggal per tahap.
 */
class TargetController extends Controller
{
    public function edit(Perbaikan $perbaikan)
    {
        $perbaikan->load(['kendaraan', 'customer', 'targetTahaps', 'kerusakans', 'tahap']);

        return view('staf.target', [
            'p' => $perbaikan,
            'tahaps' => Tahap::urut(),
            'kerusakanAwal' => $perbaikan->kerusakans->map->only(['panel', 'tindakan', 'sumber', 'keterangan'])->values(),
        ]);
    }

    public function update(Request $request, Perbaikan $perbaikan)
    {
        $data = $request->validate([
            'estimasi_selesai_final' => 'required|date|after_or_equal:'.$perbaikan->tgl_masuk->toDateString(),
            'target' => 'required|array',
            'target.*' => 'nullable|date|before_or_equal:estimasi_selesai_final',
            'catatan_customer' => 'nullable|string|max:1000',
            'kerusakan' => 'nullable|array',
            'kerusakan.*.panel' => 'required|string|max:100',
            'kerusakan.*.tindakan' => 'required|in:perbaiki,ganti',
            'kerusakan.*.sumber' => 'nullable|in:to,sa,kepala_bengkel',
            'kerusakan.*.keterangan' => 'nullable|string|max:255',
        ], [
            'target.*.before_or_equal' => 'Target tahap tidak boleh melewati estimasi selesai final.',
        ], ['estimasi_selesai_final' => 'estimasi selesai final', 'kerusakan.*.panel' => 'nama panel']);

        DB::transaction(function () use ($perbaikan, $data) {
            $lama = $perbaikan->estimasi_selesai_final;
            $perbaikan->update([
                'estimasi_selesai_final' => $data['estimasi_selesai_final'],
                'estimasi_final_oleh' => auth()->id(),
            ]);

            foreach (Tahap::urut() as $tahap) {
                $tgl = $tahap->isSelesai() ? $data['estimasi_selesai_final'] : ($data['target'][$tahap->id] ?? null);
                $perbaikan->targetTahaps()->updateOrCreate(['tahap_id' => $tahap->id], ['target_selesai' => $tgl]);
            }

            PerbaikanController::gantiKerusakan($perbaikan, $data['kerusakan'] ?? [], 'kepala_bengkel');

            $tgl = $perbaikan->estimasi_selesai_final->translatedFormat('d F Y');
            $perbaikan->logs()->create([
                'user_id' => auth()->id(),
                'tahap_id' => $perbaikan->tahap_id,
                'aksi' => 'target',
                'catatan_customer' => $data['catatan_customer']
                    ?? ($lama && ! $lama->equalTo($perbaikan->estimasi_selesai_final)
                        ? "Estimasi selesai diperbarui menjadi {$tgl}."
                        : "Pemeriksaan kepala bengkel selesai. Estimasi selesai {$tgl}."),
            ]);
        });

        return redirect()->route('spk.show', $perbaikan)->with('ok', 'Estimasi final & target tahap tersimpan.');
    }
}

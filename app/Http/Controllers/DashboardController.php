<?php

namespace App\Http\Controllers;

use App\Models\Perbaikan;
use App\Models\Tahap;
use App\Models\TargetTahap;

class DashboardController extends Controller
{
    public function index()
    {
        $tahaps = Tahap::urut();
        $aktif = Perbaikan::with(['kendaraan', 'customer', 'tahap', 'targetTahaps', 'sa', 'taksasiOrder.jenisAsuransi'])
            ->whereIn('status', ['menunggu', 'proses', 'selesai'])
            ->orderBy('tgl_masuk')
            ->get();

        $kolom = collect(['menunggu' => $aktif->where('status', 'menunggu')]);
        foreach ($tahaps as $t) {
            $kolom[$t->id] = $aktif->where('status', '!=', 'menunggu')->where('tahap_id', $t->id);
        }

        $tahapSelesai = $tahaps->firstWhere('kode', Tahap::SELESAI);

        // Rata-rata lama pengerjaan (masuk -> tahap Selesai) 30 hari terakhir.
        $selesai30 = TargetTahap::with('perbaikan')
            ->where('tahap_id', $tahapSelesai?->id)
            ->whereNotNull('selesai_at')
            ->where('selesai_at', '>=', now()->subDays(30))
            ->get();
        $rataHari = $selesai30->count()
            ? round($selesai30->avg(fn ($t) => $t->perbaikan->tgl_masuk->diffInHours($t->selesai_at) / 24), 1)
            : null;

        return view('staf.dashboard', [
            'tahaps' => $tahaps,
            'kolom' => $kolom,
            'ringkas' => [
                'di_bengkel' => $aktif->count(),
                'proses' => $aktif->whereIn('status', ['menunggu', 'proses'])->count(),
                'telat' => $aktif->filter->isTelat()->count(),
                'siap' => $aktif->where('status', 'selesai')->count(),
                'selesai_hari_ini' => TargetTahap::where('tahap_id', $tahapSelesai?->id)->whereDate('selesai_at', today())->count(),
                'rata_hari' => $rataHari,
                'jumlah_selesai_30' => $selesai30->count(),
                'belum_target' => $aktif->whereIn('status', ['menunggu', 'proses'])->whereNull('estimasi_selesai_final')->count(),
            ],
        ]);
    }
}

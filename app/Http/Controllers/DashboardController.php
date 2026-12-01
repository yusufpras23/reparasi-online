<?php

namespace App\Http\Controllers;

use App\Models\Perbaikan;
use App\Models\Tahap;

class DashboardController extends Controller
{
    public function index()
    {
        $tahaps = Tahap::urut();
        $aktif = Perbaikan::with(['kendaraan', 'customer', 'tahap', 'targetTahaps', 'sa'])
            ->whereIn('status', ['menunggu', 'proses', 'selesai'])
            ->orderBy('tgl_masuk')
            ->get();

        $kolom = collect(['menunggu' => $aktif->where('status', 'menunggu')]);
        foreach ($tahaps as $t) {
            $kolom[$t->id] = $aktif->where('status', '!=', 'menunggu')->where('tahap_id', $t->id);
        }

        return view('staf.dashboard', [
            'tahaps' => $tahaps,
            'kolom' => $kolom,
            'ringkas' => [
                'aktif' => $aktif->whereIn('status', ['menunggu', 'proses'])->count(),
                'telat' => $aktif->filter->isTelat()->count(),
                'siap' => $aktif->where('status', 'selesai')->count(),
                'belum_target' => $aktif->whereIn('status', ['menunggu', 'proses'])->whereNull('estimasi_selesai_final')->count(),
            ],
        ]);
    }
}

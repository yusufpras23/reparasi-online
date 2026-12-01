<?php

namespace App\Http\Controllers;

use App\Models\LogProgres;
use App\Models\Perbaikan;
use App\Models\Tahap;
use App\Models\TargetTahap;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Laporan: durasi aktual vs target, dan tahap yang paling sering molor.
 */
class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dari = Carbon::parse($request->query('dari', now()->subDays(30)->toDateString()))->startOfDay();
        $sampai = Carbon::parse($request->query('sampai', now()->toDateString()))->endOfDay();

        // Tahap yang selesai dalam periode.
        $rows = TargetTahap::with('tahap')
            ->whereNotNull('mulai_at')->whereNotNull('selesai_at')
            ->whereBetween('selesai_at', [$dari, $sampai])
            ->get();

        $perTahap = Tahap::urut()->reject->isSelesai()->map(function (Tahap $t) use ($rows) {
            $r = $rows->where('tahap_id', $t->id);
            $denganTarget = $r->filter(fn ($x) => $x->target_selesai);
            $telat = $denganTarget->filter->isTelat();

            return [
                'tahap' => $t,
                'jumlah' => $r->count(),
                'rata_jam' => $r->count() ? round($r->avg(fn ($x) => $x->durasiJam()), 1) : null,
                'dengan_target' => $denganTarget->count(),
                'telat' => $telat->count(),
                'persen_telat' => $denganTarget->count() ? round($telat->count() / $denganTarget->count() * 100) : 0,
                'rata_telat_hari' => $telat->count()
                    ? round($telat->avg(fn ($x) => $x->target_selesai->copy()->endOfDay()->diffInHours($x->selesai_at) / 24), 1)
                    : null,
            ];
        })->values();

        // Mobil yang keluar/selesai dalam periode: estimasi vs aktual.
        $mobil = Perbaikan::with(['kendaraan', 'targetTahaps'])
            ->whereIn('status', ['selesai', 'keluar'])
            ->get()
            ->map(function (Perbaikan $p) {
                $selesai = $p->targetTahaps->firstWhere('tahap_id', Tahap::urut()->firstWhere('kode', Tahap::SELESAI)?->id)?->selesai_at;
                $p->tgl_selesai_aktual = $selesai;
                $est = $p->estimasiSelesai();
                $p->molor_hari = ($selesai && $est && $selesai->gt($est->copy()->endOfDay()))
                    ? (int) ceil($est->copy()->endOfDay()->diffInHours($selesai) / 24) : 0;

                return $p;
            })
            ->filter(fn ($p) => $p->tgl_selesai_aktual && $p->tgl_selesai_aktual->between($dari, $sampai))
            ->sortByDesc('molor_hari')->values();

        $alasan = LogProgres::with('alasan')
            ->whereNotNull('alasan_keterlambatan_id')
            ->whereBetween('created_at', [$dari, $sampai])
            ->get()
            ->groupBy('alasan.nama')
            ->map->count()
            ->sortDesc();

        return view('staf.laporan', [
            'dari' => $dari, 'sampai' => $sampai,
            'perTahap' => $perTahap,
            'mobil' => $mobil,
            'alasan' => $alasan,
            'ringkas' => [
                'mobil_selesai' => $mobil->count(),
                'tepat_waktu' => $mobil->where('molor_hari', 0)->count(),
                'rata_hari' => $mobil->count()
                    ? round($mobil->avg(fn ($p) => $p->tgl_masuk->diffInHours($p->tgl_selesai_aktual) / 24), 1) : null,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Perbaikan;
use App\Models\Tahap;
use Illuminate\Http\Request;

/**
 * Halaman untuk customer: cek progres tanpa login.
 */
class CustomerPortalController extends Controller
{
    public function form()
    {
        return view('customer.form');
    }

    public function cari(Request $request)
    {
        $data = $request->validate([
            'no_polisi' => 'required|string|max:20',
            'no_spk' => 'required|string|max:30',
        ], [], ['no_polisi' => 'nomor polisi', 'no_spk' => 'nomor SPK']);

        $nopol = Kendaraan::normalisasiNoPolisi($data['no_polisi']);
        $perbaikan = Perbaikan::where('no_spk', trim($data['no_spk']))
            ->whereHas('kendaraan', fn ($q) => $q->where('no_polisi', $nopol))
            ->first();

        if (! $perbaikan) {
            return back()->withInput()->withErrors([
                'no_spk' => 'Data tidak ditemukan. Periksa kembali nomor polisi dan nomor SPK Anda.',
            ]);
        }

        return redirect()->route('customer.progres', $perbaikan->kode_akses);
    }

    public function progres(string $kode)
    {
        $perbaikan = Perbaikan::where('kode_akses', $kode)
            ->with(['kendaraan', 'customer', 'sa', 'tahap', 'targetTahaps', 'kerusakans', 'fotos',
                'taksasiOrder.jenisAsuransi', 'logs' => fn ($q) => $q->whereNotNull('catatan_customer')->with('tahap')])
            ->firstOrFail();

        // SPK-SPK mobil ini yang dikerjakan bersama tampil sebagai satu progres.
        $grup = $perbaikan->bareng()->where('customer_id', $perbaikan->customer_id)->values();
        $grup->each->loadMissing(['kerusakans', 'taksasiOrder.jenisAsuransi']);

        return view('customer.progres', [
            'p' => $perbaikan,
            'grup' => $grup,
            // Mobil yang sama bisa punya beberapa SPK (mis. klaim lain / kunjungan sebelumnya).
            // Hanya yang customer-nya sama, supaya pemilik lama/baru tidak saling melihat.
            'spkLain' => $perbaikan->spkLainMobilIni()->where('customer_id', $perbaikan->customer_id)
                ->whereNotIn('id', $grup->pluck('id'))->load('tahap'),
            'tahaps' => Tahap::urut(),
        ]);
    }

    public function setuju(string $kode)
    {
        $perbaikan = Perbaikan::where('kode_akses', $kode)->firstOrFail();
        abort_if($perbaikan->isAsuransi() || ! $perbaikan->estimasi_biaya, 404);

        if (! $perbaikan->disetujui_customer_at) {
            $perbaikan->update(['disetujui_customer_at' => now()]);
            $perbaikan->logs()->create([
                'aksi' => 'catatan',
                'catatan_customer' => 'Customer menyetujui estimasi biaya lewat halaman cek progres.',
            ]);
        }

        return redirect()->route('customer.progres', $kode)->with('ok', 'Terima kasih, persetujuan Anda sudah kami terima.');
    }
}

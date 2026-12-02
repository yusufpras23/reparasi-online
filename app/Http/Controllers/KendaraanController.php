<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Illuminate\Http\Request;

/**
 * Daftar mobil dan riwayat klaim (TO/SPK) per mobil.
 */
class KendaraanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $data = Kendaraan::with('customer')
            ->withCount('perbaikans')
            ->when($q, function ($query) use ($q) {
                $nopol = Kendaraan::normalisasiNoPolisi($q);
                $query->where(fn ($w) => $w->where('no_polisi', 'like', "%{$nopol}%")->orWhereRaw("REPLACE(no_polisi, ' ', '') LIKE ?", ['%'.str_replace(' ', '', strtoupper($q)).'%'])
                    ->orWhere('no_polisi', 'like', "%{$q}%")
                    ->orWhere('merk_tipe', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$q}%")));
            })
            ->orderBy('no_polisi')
            ->paginate(25)->withQueryString();

        return view('staf.kendaraan.index', compact('data', 'q'));
    }

    public function show(Kendaraan $kendaraan)
    {
        $kendaraan->load(['customer', 'perbaikans' => fn ($q) => $q->with(['tahap', 'taksasiOrder.jenisAsuransi', 'targetTahaps', 'customer'])
            ->latest('tgl_masuk')->latest('id')]);

        return view('staf.kendaraan.show', ['k' => $kendaraan]);
    }
}

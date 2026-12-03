<?php

namespace App\Http\Controllers;

use App\Models\AlasanKeterlambatan;
use App\Models\JenisAsuransi;
use App\Models\Tahap;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    public function index()
    {
        return view('staf.master', [
            'alasans' => AlasanKeterlambatan::orderBy('nama')->get(),
            'asuransis' => JenisAsuransi::orderBy('nama')->get(),
            'tahaps' => Tahap::urut(),
        ]);
    }

    public function simpanAlasan(Request $request)
    {
        $data = $request->validate(['nama' => 'required|string|max:100|unique:alasan_keterlambatans,nama']);
        AlasanKeterlambatan::create($data);

        return back()->with('ok', 'Alasan ditambahkan.');
    }

    public function toggleAlasan(AlasanKeterlambatan $alasan)
    {
        $alasan->update(['aktif' => ! $alasan->aktif]);

        return back()->with('ok', 'Status alasan diubah.');
    }

    public function simpanAsuransi(Request $request)
    {
        $data = $request->validate(['nama' => 'required|string|max:100|unique:jenis_asuransis,nama']);
        JenisAsuransi::create($data);

        return back()->with('ok', 'Asuransi ditambahkan.');
    }

    public function simpanTahap(Request $request)
    {
        $data = $request->validate(['default_hari' => 'required|array', 'default_hari.*' => 'integer|min:0|max:30']);
        foreach ($data['default_hari'] as $id => $hari) {
            Tahap::whereKey($id)->update(['default_hari' => $hari]);
        }

        return back()->with('ok', 'Lama standar tiap tahap disimpan.');
    }
}

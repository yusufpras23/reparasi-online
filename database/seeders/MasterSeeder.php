<?php

namespace Database\Seeders;

use App\Models\AlasanKeterlambatan;
use App\Models\JenisAsuransi;
use App\Models\Tahap;
use Illuminate\Database\Seeder;

/**
 * Data master yang wajib ada (aman dijalankan berulang).
 */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $tahaps = [
            // urutan, nama, kode, wajib foto, lama standar (hari)
            [1, 'Bongkar', 'bongkar', false, 1],
            [2, 'Ketok', 'ketok', false, 2],
            [3, 'Dempul', 'dempul', true, 1],
            [4, 'Cat', 'cat', false, 2],
            [5, 'Poles', 'poles', false, 1],
            [6, 'Cuci', 'cuci', false, 0],
            [7, 'Finishing', 'finishing', true, 1],
            [8, 'Selesai', 'selesai', false, 0],
        ];
        foreach ($tahaps as [$urutan, $nama, $kode, $foto, $hari]) {
            Tahap::updateOrCreate(['kode' => $kode], [
                'urutan' => $urutan, 'nama' => $nama, 'wajib_foto' => $foto, 'default_hari' => $hari,
            ]);
        }

        foreach ([
            'Menunggu spare part',
            'Menunggu persetujuan tambahan dari asuransi',
            'Menunggu persetujuan customer',
            'Ditemukan kerusakan tambahan',
            'Antrian booth / oven cat',
            'Tenaga kerja kurang',
            'Cat belum kering / cuaca',
            'Hasil kurang rapi, dikerjakan ulang',
            'Lainnya',
        ] as $alasan) {
            AlasanKeterlambatan::firstOrCreate(['nama' => $alasan]);
        }

        JenisAsuransi::firstOrCreate(['nama' => 'Aswata']);
    }
}

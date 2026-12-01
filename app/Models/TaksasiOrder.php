<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaksasiOrder extends Model
{
    protected $fillable = [
        'perbaikan_id', 'jenis_asuransi_id', 'kendaraan_id', 'no_to', 'no_lks', 'surveyor', 'cabang',
        'tgl_survey', 'tgl_terbit', 'berlaku_sampai', 'nilai_or',
    ];

    protected function casts(): array
    {
        return [
            'tgl_survey' => 'date',
            'tgl_terbit' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function jenisAsuransi()
    {
        return $this->belongsTo(JenisAsuransi::class);
    }

    public function perbaikan()
    {
        return $this->belongsTo(Perbaikan::class);
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class);
    }
}

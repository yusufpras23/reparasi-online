<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kerusakan extends Model
{
    public const TINDAKAN = ['perbaiki' => 'Perbaiki', 'ganti' => 'Ganti'];

    public const SUMBER = ['to' => 'Taksasi Order', 'sa' => 'SA', 'kepala_bengkel' => 'Kepala Bengkel'];

    protected $fillable = ['perbaikan_id', 'panel', 'tindakan', 'sumber', 'keterangan'];

    public function perbaikan()
    {
        return $this->belongsTo(Perbaikan::class);
    }
}

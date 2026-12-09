<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogProgres extends Model
{
    protected $table = 'log_progres';

    protected $fillable = [
        'perbaikan_id', 'tahap_id', 'user_id', 'aksi', 'catatan_customer',
        'alasan_keterlambatan_id', 'keterangan_terlambat',
    ];

    public function tahap()
    {
        return $this->belongsTo(Tahap::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function alasan()
    {
        return $this->belongsTo(AlasanKeterlambatan::class, 'alasan_keterlambatan_id');
    }
}

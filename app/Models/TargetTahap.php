<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TargetTahap extends Model
{
    protected $fillable = ['perbaikan_id', 'tahap_id', 'target_selesai', 'mulai_at', 'selesai_at'];

    protected function casts(): array
    {
        return [
            'target_selesai' => 'date',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function tahap()
    {
        return $this->belongsTo(Tahap::class);
    }

    public function perbaikan()
    {
        return $this->belongsTo(Perbaikan::class);
    }

    /** Telat = sudah lewat target (akhir hari target) dan belum selesai, atau selesai sesudah target. */
    public function isTelat(): bool
    {
        if (! $this->target_selesai) {
            return false;
        }
        $batas = $this->target_selesai->copy()->endOfDay();

        return $this->selesai_at ? $this->selesai_at->gt($batas) : now()->gt($batas);
    }

    /** Durasi aktual dalam jam (null bila belum mulai/selesai). */
    public function durasiJam(): ?float
    {
        if (! $this->mulai_at || ! $this->selesai_at) {
            return null;
        }

        return round($this->mulai_at->diffInMinutes($this->selesai_at) / 60, 1);
    }
}

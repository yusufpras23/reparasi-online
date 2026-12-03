<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tahap extends Model
{
    public const SELESAI = 'selesai';

    protected $fillable = ['urutan', 'nama', 'kode', 'wajib_foto', 'default_hari'];

    protected function casts(): array
    {
        return ['wajib_foto' => 'boolean'];
    }

    /** Semua tahap berurutan, di-cache per request. */
    public static function urut()
    {
        return once(fn () => static::orderBy('urutan')->get());
    }

    public function isSelesai(): bool
    {
        return $this->kode === self::SELESAI;
    }
}

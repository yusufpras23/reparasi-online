<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Foto extends Model
{
    public const JENIS = [
        'serah_terima' => 'Serah terima',
        'dempul' => 'Dempul',
        'finishing' => 'Finishing',
        'part_diganti' => 'Part diganti',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = ['perbaikan_id', 'tahap_id', 'user_id', 'jenis', 'path', 'keterangan'];

    public function getUrlAttribute(): string
    {
        // asset() memakai alamat yang sedang dibuka (mis. IP laptop dari HP), bukan APP_URL.
        return asset('storage/'.$this->path);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tahap()
    {
        return $this->belongsTo(Tahap::class);
    }
}

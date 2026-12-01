<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlasanKeterlambatan extends Model
{
    protected $fillable = ['nama', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}

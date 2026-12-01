<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['nama', 'no_hp', 'alamat'];

    public function kendaraans()
    {
        return $this->hasMany(Kendaraan::class);
    }

    public function perbaikans()
    {
        return $this->hasMany(Perbaikan::class);
    }
}

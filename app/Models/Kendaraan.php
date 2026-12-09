<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kendaraan extends Model
{
    protected $fillable = ['customer_id', 'no_polisi', 'merk_tipe', 'tahun', 'warna', 'no_rangka', 'no_mesin'];

    /** Simpan no polisi selalu dalam format "B 1234 ABC" (huruf besar, satu spasi). */
    public static function normalisasiNoPolisi(?string $nopol): string
    {
        $nopol = strtoupper(trim((string) $nopol));
        $nopol = preg_replace('/\s+/', '', $nopol);
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $nopol, $m)) {
            return trim($m[1].' '.$m[2].' '.$m[3]);
        }

        return $nopol;
    }

    public function setNoPolisiAttribute($value): void
    {
        $this->attributes['no_polisi'] = self::normalisasiNoPolisi($value);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function perbaikans()
    {
        return $this->hasMany(Perbaikan::class);
    }

    public function taksasiOrders()
    {
        return $this->hasMany(TaksasiOrder::class);
    }
}

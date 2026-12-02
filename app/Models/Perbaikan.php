<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Satu SPK (Surat Perintah Kerja).
 */
class Perbaikan extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu dikerjakan',
        'proses' => 'Sedang dikerjakan',
        'selesai' => 'Selesai, siap diambil',
        'keluar' => 'Sudah diambil',
    ];

    public const JENIS = ['asuransi' => 'Asuransi', 'umum' => 'Umum (non-asuransi)'];

    protected $fillable = [
        'no_spk', 'kendaraan_id', 'customer_id', 'jenis_pengerjaan', 'sa_id',
        'tgl_masuk', 'estimasi_selesai_awal', 'estimasi_selesai_final', 'estimasi_final_oleh',
        'tahap_id', 'status', 'kode_akses', 'estimasi_biaya', 'disetujui_customer_at', 'catatan', 'tgl_keluar',
    ];

    protected function casts(): array
    {
        return [
            'tgl_masuk' => 'date',
            'estimasi_selesai_awal' => 'date',
            'estimasi_selesai_final' => 'date',
            'disetujui_customer_at' => 'datetime',
            'tgl_keluar' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Perbaikan $p) {
            if (! $p->kode_akses) {
                do {
                    $kode = Str::upper(Str::random(8));
                } while (static::where('kode_akses', $kode)->exists());
                $p->kode_akses = $kode;
            }
        });

        // Setiap SPK baru otomatis punya baris target untuk ke-8 tahap.
        static::created(function (Perbaikan $p) {
            foreach (Tahap::urut() as $tahap) {
                $p->targetTahaps()->firstOrCreate(['tahap_id' => $tahap->id]);
            }
        });
    }

    // ---------- Relasi ----------

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /** Satu TO = satu SPK (khusus pengerjaan asuransi). */
    public function taksasiOrder()
    {
        return $this->hasOne(TaksasiOrder::class);
    }

    public function sa()
    {
        return $this->belongsTo(User::class, 'sa_id');
    }

    public function tahap()
    {
        return $this->belongsTo(Tahap::class);
    }

    public function kerusakans()
    {
        return $this->hasMany(Kerusakan::class);
    }

    public function targetTahaps()
    {
        return $this->hasMany(TargetTahap::class);
    }

    public function logs()
    {
        return $this->hasMany(LogProgres::class)->latest('id');
    }

    public function fotos()
    {
        return $this->hasMany(Foto::class)->latest('id');
    }

    // ---------- Bantuan ----------

    public function isAsuransi(): bool
    {
        return $this->jenis_pengerjaan === 'asuransi';
    }

    /** OR (risiko sendiri) dari TO SPK ini. */
    public function nilaiOr(): int
    {
        return (int) $this->taksasiOrder?->nilai_or;
    }

    /** Nama asuransi dari TO, mis. "Aswata". */
    public function namaAsuransi(): string
    {
        return (string) $this->taksasiOrder?->jenisAsuransi?->nama;
    }

    /**
     * SPK-SPK satu mobil yang dikerjakan bersama (termasuk SPK ini), urut no SPK.
     * Mobil yang masih di bengkel: semua SPK mobil itu yang belum keluar.
     * Mobil yang sudah keluar: SPK mobil itu dengan tanggal masuk yang sama.
     */
    public function bareng(): Collection
    {
        $q = static::where('kendaraan_id', $this->kendaraan_id);
        $this->status === 'keluar'
            ? $q->where('status', 'keluar')->whereDate('tgl_masuk', $this->tgl_masuk)
            : $q->where('status', '!=', 'keluar');

        return $q->get()->push($this)->unique('id')
            ->map(fn ($x) => $x->is($this) ? $this : $x)
            ->sortBy(fn ($x) => [(int) $x->no_spk, $x->no_spk])->values();
    }

    /** SPK lain untuk mobil yang sama (terbaru dulu). */
    public function spkLainMobilIni()
    {
        return static::where('kendaraan_id', $this->kendaraan_id)->whereKeyNot($this->id)
            ->latest('tgl_masuk')->latest('id')->get();
    }

    public function estimasiSelesai(): ?Carbon
    {
        return $this->estimasi_selesai_final ?? $this->estimasi_selesai_awal;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getLinkCustomerAttribute(): string
    {
        return route('customer.progres', $this->kode_akses);
    }

    public function targetUntuk(Tahap|int|null $tahap): ?TargetTahap
    {
        $id = $tahap instanceof Tahap ? $tahap->id : $tahap;

        return $this->targetTahaps->firstWhere('tahap_id', $id);
    }

    /** Tahap aktif sudah lewat target? */
    public function isTahapTelat(): bool
    {
        if (! $this->tahap_id || in_array($this->status, ['selesai', 'keluar'])) {
            return false;
        }

        return (bool) $this->targetUntuk($this->tahap_id)?->isTelat();
    }

    /** Lewat estimasi selesai keseluruhan dan mobil belum selesai? */
    public function isLewatEstimasi(): bool
    {
        $est = $this->estimasiSelesai();

        return $est && ! in_array($this->status, ['selesai', 'keluar']) && now()->gt($est->copy()->endOfDay());
    }

    public function isTelat(): bool
    {
        return $this->isTahapTelat() || $this->isLewatEstimasi();
    }

    public function tahapBerikutnya(): ?Tahap
    {
        $semua = Tahap::urut();
        if (! $this->tahap_id) {
            return $semua->first();
        }
        $sekarang = $semua->firstWhere('id', $this->tahap_id);

        return $semua->first(fn ($t) => $t->urutan > $sekarang->urutan);
    }

    /** Persen kemajuan berdasarkan urutan tahap. */
    public function persen(): int
    {
        if (in_array($this->status, ['selesai', 'keluar'])) {
            return 100;
        }
        if (! $this->tahap) {
            return 0;
        }
        $total = Tahap::urut()->count();

        return (int) round(($this->tahap->urutan - 1) / max($total - 1, 1) * 100);
    }

    /** Nomor HP SA dalam format wa.me (62...). */
    public static function nomorWa(?string $hp): ?string
    {
        $hp = preg_replace('/\D/', '', (string) $hp);
        if ($hp === '') {
            return null;
        }
        if (str_starts_with($hp, '0')) {
            $hp = '62'.substr($hp, 1);
        }

        return $hp;
    }
}

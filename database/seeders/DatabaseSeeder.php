<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Foto;
use App\Models\JenisAsuransi;
use App\Models\Kendaraan;
use App\Models\Perbaikan;
use App\Models\Tahap;
use App\Models\TaksasiOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh supaya aplikasi langsung bisa dicoba.
 * Jalankan: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MasterSeeder::class);
        Model::unguard(); // supaya created_at contoh bisa diisi mundur

        $admin = User::create(['name' => 'Admin Bengkel', 'username' => 'admin', 'role' => 'admin', 'no_hp' => '081200000001', 'password' => 'password']);
        $sa = User::create(['name' => 'Yusuf (SA)', 'username' => 'sa', 'role' => 'sa', 'no_hp' => '081200000002', 'password' => 'password']);
        $kabeng = User::create(['name' => 'Pak Darto (Kepala Bengkel)', 'username' => 'kabeng', 'role' => 'kepala_bengkel', 'no_hp' => '081200000003', 'password' => 'password']);
        $staf = User::create(['name' => 'Andi (Staf)', 'username' => 'staf', 'role' => 'staf', 'no_hp' => '081200000004', 'password' => 'password']);

        $aswata = JenisAsuransi::where('nama', 'Aswata')->first();
        $tahap = Tahap::orderBy('urutan')->get()->keyBy('kode');
        $hari = fn (int $n) => Carbon::today()->addDays($n);

        // [nopol, merk, warna, tahun, customer, hp, jenis, masuk(hari lalu), tahap sekarang, telat?, kerusakan]
        $contoh = [
            ['B 1377 CZL', 'Honda HRV RU1 1.5 E CVT', 'Abu Abu Baja Metalik', '2019', 'PT Mustika Karya Anugrah', '081311110001', 'asuransi', 6, 'cat', false,
                [['Bumper Depan', 'perbaiki'], ['Handle Pintu Depan Kiri', 'ganti'], ['Kaca Pintu Depan LH', 'ganti'], ['Pintu Depan RH', 'perbaiki'], ['Quarter Panel LH', 'perbaiki'], ['Spion LH', 'ganti']]],
            ['B 1360 JPA', 'Mercedes-Benz C200', 'Hitam', '2020', 'Antonius R.A.', '081311110002', 'asuransi', 9, 'dempul', true,
                [['Bumper Depan', 'perbaiki'], ['Grill Depan', 'ganti'], ['Cover Bawah Bumper Depan', 'ganti']]],
            ['B 2045 TKS', 'Toyota Avanza 1.3 G', 'Putih', '2021', 'Siti Rahmawati', '081311110003', 'umum', 3, 'ketok', false,
                [['Pintu Belakang Kanan', 'perbaiki'], ['Fender Belakang Kanan', 'perbaiki']]],
            ['B 1890 KLM', 'Toyota Innova Reborn 2.4 V', 'Silver', '2018', 'Budi Santoso', '081311110004', 'asuransi', 12, 'finishing', true,
                [['Kap Mesin', 'perbaiki'], ['Fender Depan Kiri', 'perbaiki'], ['Lampu Depan Kiri', 'ganti']]],
            ['B 1122 ABC', 'Daihatsu Xenia 1.3 R', 'Merah', '2017', 'Dewi Lestari', '081311110005', 'umum', 1, null, false,
                [['Bumper Belakang', 'perbaiki']]],
            ['B 2233 XYZ', 'Mitsubishi Xpander Ultimate', 'Hitam', '2022', 'CV Sinar Jaya', '081311110006', 'asuransi', 8, 'selesai', false,
                [['Pintu Depan Kanan', 'perbaiki'], ['Spion Kanan', 'ganti']]],
            ['B 3344 DEF', 'Honda Brio Satya E', 'Kuning', '2020', 'Rina Marlina', '081311110007', 'asuransi', 20, 'keluar', false,
                [['Bumper Depan', 'perbaiki'], ['Kap Mesin', 'perbaiki']]],
            // Mobil yang sama dengan contoh pertama: SPK lama yang sudah keluar (1 mobil bisa banyak SPK).
            ['B 1377 CZL', 'Honda HRV RU1 1.5 E CVT', 'Abu Abu Baja Metalik', '2019', 'PT Mustika Karya Anugrah', '081311110001', 'umum', 90, 'keluar', false,
                [['Pintu Belakang Kiri', 'perbaiki']]],
        ];

        foreach ($contoh as $i => [$nopol, $merk, $warna, $tahun, $nama, $hp, $jenis, $masuk, $kodeTahap, $telat, $rusak]) {
            $cust = Customer::firstOrCreate(['nama' => $nama], ['no_hp' => $hp, 'alamat' => 'Jakarta']);
            $mobil = Kendaraan::firstOrCreate(['no_polisi' => $nopol], ['customer_id' => $cust->id, 'merk_tipe' => $merk, 'warna' => $warna, 'tahun' => $tahun]);
            $tglMasuk = $hari(-$masuk);

            $p = Perbaikan::create([
                'no_spk' => (string) (39907 + $i),
                'kendaraan_id' => $mobil->id, 'customer_id' => $cust->id,
                'jenis_pengerjaan' => $jenis, 'sa_id' => $sa->id,
                'tgl_masuk' => $tglMasuk,
                'estimasi_selesai_awal' => $tglMasuk->copy()->addDays(7),
                'estimasi_biaya' => $jenis === 'umum' ? 1750000 + $i * 250000 : null,
                'disetujui_customer_at' => $jenis === 'umum' && $kodeTahap ? $tglMasuk : null,
            ]);
            // Kode akses tetap supaya mudah dicoba: link /progres/DEMO0001 dst.
            $p->update(['kode_akses' => 'DEMO'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)]);

            if ($jenis === 'asuransi') {
                $buatTo = fn (int $n, int $or) => TaksasiOrder::create([
                    'perbaikan_id' => $p->id, 'jenis_asuransi_id' => $aswata->id, 'kendaraan_id' => $mobil->id,
                    'no_to' => (string) (3353788 + $i * 10 + $n), 'no_lks' => '087.3003.301.2026.'.str_pad((string) (954 + $i), 6, '0', STR_PAD_LEFT).'.00',
                    'surveyor' => 'Dwi Ary Wibowo', 'cabang' => 'JCC', 'tgl_survey' => $tglMasuk->copy()->subDays(2 - $n * 3),
                    'tgl_terbit' => $tglMasuk->copy()->subDay()->addDays($n * 3), 'berlaku_sampai' => $tglMasuk->copy()->addDays(30), 'nilai_or' => $or,
                ]);
                $buatTo(0, 300000);
                if ($i === 0) {
                    $buatTo(1, 300000); // contoh TO tambahan (kerusakan tambahan disetujui asuransi)
                }
            }

            foreach ($rusak as [$panel, $tindakan]) {
                $p->kerusakans()->create(['panel' => $panel, 'tindakan' => $tindakan, 'sumber' => $jenis === 'asuransi' ? 'to' : 'sa']);
            }

            $p->logs()->create(['user_id' => $sa->id, 'aksi' => 'catatan', 'catatan_customer' => 'Mobil diterima di bengkel Auto Look dan sedang menunggu pengecekan.', 'created_at' => $tglMasuk->copy()->setTime(9, 0)]);
            $this->fotoContoh($p, 'serah_terima', null, $staf, $tglMasuk->copy()->setTime(9, 10));

            if (! $kodeTahap) {
                continue; // masih menunggu, target belum diatur
            }

            // Kepala bengkel tetapkan target per tahap (berdasar lama standar).
            $tgl = $tglMasuk->copy();
            foreach ($tahap as $t) {
                $tgl = $t->kode === 'selesai' ? $tgl : $tgl->copy()->addDays($t->default_hari);
                $p->targetTahaps()->where('tahap_id', $t->id)->update(['target_selesai' => $tgl->toDateString()]);
            }
            $p->update(['estimasi_selesai_final' => $tgl, 'estimasi_final_oleh' => $kabeng->id]);
            $p->logs()->create(['user_id' => $kabeng->id, 'aksi' => 'target', 'catatan_customer' => 'Pemeriksaan kepala bengkel selesai. Estimasi selesai '.$tgl->locale('id')->translatedFormat('d F Y').'.', 'created_at' => $tglMasuk->copy()->setTime(11, 0)]);

            // Jalankan tahap-tahap sampai tahap sekarang.
            $sampai = $kodeTahap === 'keluar' ? 'selesai' : $kodeTahap;
            $jam = $tglMasuk->copy()->setTime(13, 0);
            $p->load('targetTahaps');
            foreach ($tahap as $t) {
                $tt = $p->targetUntuk($t);
                // Mobil telat: tahap sebelumnya dikerjakan lebih lama dari target.
                $lama = $telat ? $t->default_hari + 2 : max($t->default_hari, 0);
                $mulai = $jam->copy();
                $selesai = $mulai->copy()->addDays($lama)->setTime(rand(10, 16), rand(0, 59));
                if ($selesai->lt($mulai->copy()->addHours(2))) {
                    $selesai = $mulai->copy()->addHours(rand(2, 4));
                }
                if ($selesai->isFuture()) {
                    $selesai = $mulai->copy()->addMinutes((int) max(10, $mulai->diffInMinutes(now()) / 2));
                }

                if ($t->kode === $sampai) {
                    $tt->update(['mulai_at' => $mulai, 'selesai_at' => $t->kode === 'selesai' ? $mulai : null]);
                    $p->logs()->create(['user_id' => $staf->id, 'tahap_id' => $t->id, 'aksi' => 'pindah_tahap',
                        'catatan_customer' => $t->kode === 'selesai' ? 'Perbaikan selesai. Mobil siap diambil, silakan hubungi SA kami.' : "Mobil masuk tahap {$t->nama}.",
                        'created_at' => $mulai]);
                    break;
                }

                $tt->update(['mulai_at' => $mulai, 'selesai_at' => $selesai]);
                $p->logs()->create(['user_id' => $staf->id, 'tahap_id' => $t->id, 'aksi' => 'pindah_tahap',
                    'catatan_customer' => "Mobil masuk tahap {$t->nama}.", 'created_at' => $mulai]);
                if ($t->wajib_foto) {
                    $this->fotoContoh($p, $t->kode, $t->id, $staf, $selesai);
                    if ($t->kode === 'finishing') {
                        $this->fotoContoh($p, 'part_diganti', $t->id, $staf, $selesai);
                    }
                }
                if ($tt->fresh()->isTelat()) {
                    $p->logs()->create(['user_id' => $staf->id, 'tahap_id' => $t->id, 'aksi' => 'catatan',
                        'catatan_customer' => 'Ada sedikit keterlambatan, mohon maaf atas ketidaknyamanannya.',
                        'alasan_keterlambatan_id' => [1, 5, 6][$i % 3], 'created_at' => $selesai]);
                }
                $jam = $selesai->copy();
            }

            $p->update([
                'tahap_id' => $tahap[$sampai]->id,
                'status' => match ($kodeTahap) {
                    'selesai' => 'selesai', 'keluar' => 'keluar', default => 'proses'
                },
                'tgl_keluar' => $kodeTahap === 'keluar' ? $jam->copy()->addDay() : null,
            ]);
        }

        $this->command?->info('Data contoh siap. Login: admin / sa / kabeng / staf, password: password');
        $this->command?->info('Contoh link customer: '.url('/progres/DEMO0001').'  (atau cek dengan No Polisi B 1377 CZL + No SPK 39907)');
    }

    /** Buat gambar contoh (SVG) supaya galeri foto tidak kosong. */
    private function fotoContoh(Perbaikan $p, string $jenis, ?int $tahapId, User $user, Carbon $waktu): void
    {
        $warna = ['serah_terima' => '#64748b', 'dempul' => '#a16207', 'finishing' => '#15803d', 'part_diganti' => '#b91c1c'][$jenis] ?? '#1e40af';
        $label = Foto::JENIS[$jenis];
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480">
  <rect width="640" height="480" fill="{$warna}"/>
  <path d="M120 300 L180 230 L460 230 L520 300 L540 330 L100 330 Z" fill="#ffffff" opacity=".85"/>
  <circle cx="200" cy="335" r="38" fill="#1f2937"/><circle cx="440" cy="335" r="38" fill="#1f2937"/>
  <text x="320" y="110" font-family="Arial" font-size="40" fill="#fff" text-anchor="middle">FOTO CONTOH</text>
  <text x="320" y="160" font-family="Arial" font-size="30" fill="#fff" text-anchor="middle">{$label} · {$p->kendaraan->no_polisi}</text>
</svg>
SVG;
        $path = "foto/{$p->id}/contoh-{$jenis}-".uniqid().'.svg';
        Storage::disk('public')->put($path, $svg);
        $p->fotos()->create(['tahap_id' => $tahapId, 'user_id' => $user->id, 'jenis' => $jenis, 'path' => $path, 'created_at' => $waktu, 'updated_at' => $waktu]);
    }
}

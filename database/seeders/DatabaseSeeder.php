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
        $sa = User::create(['name' => 'Yusuf', 'username' => 'sa', 'role' => 'sa', 'no_hp' => '081200000002', 'password' => 'password']);
        $kabeng = User::create(['name' => 'Pak Darto', 'username' => 'kabeng', 'role' => 'kepala_bengkel', 'no_hp' => '081200000003', 'password' => 'password']);
        $staf = User::create(['name' => 'Andi', 'username' => 'staf', 'role' => 'staf', 'no_hp' => '081200000004', 'password' => 'password']);

        $aswata = JenisAsuransi::where('nama', 'Aswata')->first();
        $tahap = Tahap::orderBy('urutan')->get()->keyBy('kode');
        $hari = fn (int $n) => Carbon::today()->addDays($n);

        $contoh = $this->daftarContoh();

        foreach ($contoh as $i => [$noSpk, $nopol, $merk, $warna, $tahun, $nama, $hp, $jenis, $masuk, $kodeTahap, $telat, $rusak]) {
            $cust = Customer::firstOrCreate(['nama' => $nama], ['no_hp' => $hp, 'alamat' => 'Jakarta']);
            $mobil = Kendaraan::firstOrCreate(['no_polisi' => $nopol], ['customer_id' => $cust->id, 'merk_tipe' => $merk, 'warna' => $warna, 'tahun' => $tahun]);
            $tglMasuk = $hari(-$masuk);

            $p = Perbaikan::create([
                'no_spk' => (string) $noSpk,
                'kendaraan_id' => $mobil->id, 'customer_id' => $cust->id,
                'jenis_pengerjaan' => $jenis, 'sa_id' => $sa->id,
                'tgl_masuk' => $tglMasuk,
                'estimasi_selesai_awal' => $tglMasuk->copy()->addDays(7),
                'estimasi_biaya' => $jenis === 'umum' ? 1500000 + ($i % 12) * 250000 : null,
                'disetujui_customer_at' => $jenis === 'umum' && $kodeTahap ? $tglMasuk : null,
            ]);
            // Kode akses tetap supaya mudah dicoba: link /progres/DEMO0001 dst.
            $p->update(['kode_akses' => 'DEMO'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)]);

            if ($jenis === 'asuransi') {
                TaksasiOrder::create([
                    'perbaikan_id' => $p->id, 'jenis_asuransi_id' => $aswata->id, 'kendaraan_id' => $mobil->id,
                    'no_to' => (string) (3353788 + $i), 'no_lks' => '087.3003.301.2026.'.str_pad((string) (954 + $i), 6, '0', STR_PAD_LEFT).'.00',
                    'surveyor' => 'Dwi Ary Wibowo', 'cabang' => 'JCC', 'tgl_survey' => $tglMasuk->copy()->subDays(2),
                    'tgl_terbit' => $tglMasuk->copy()->subDay(), 'berlaku_sampai' => $tglMasuk->copy()->addDays(30), 'nilai_or' => 300000,
                ]);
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

        // 2 mobil baru saja selesai hari ini, supaya kartu "Selesai Hari Ini" terisi.
        Perbaikan::where('status', 'selesai')->latest('tgl_masuk')->take(2)->get()->each(function (Perbaikan $p) use ($tahap) {
            $p->targetUntuk($tahap['selesai'])?->update(['mulai_at' => now()->subHour(), 'selesai_at' => now()->subHour()]);
        });

        $this->command?->info('Data contoh siap. Login: admin / sa / kabeng / staf, password: password');
        $this->command?->info('Data: 40 mobil (15 dikerjakan, 10 siap diambil, 15 sudah diambil), '.count($contoh).' SPK.');
        $this->command?->info('Contoh cek customer: No Polisi B 123 AWS + No SPK 112, atau '.url('/progres/DEMO0001'));
    }

    /**
     * 40 mobil contoh: 15 sedang dikerjakan, 10 selesai (siap diambil), 15 sudah diambil.
     * Beberapa mobil punya lebih dari 1 SPK dengan nomor urut (mis. B 123 AWS: SPK 152 & 153).
     * Hasil: daftar SPK [no_spk, nopol, merk, warna, tahun, customer, hp, jenis, masuk(hari lalu), tahap, telat?, kerusakan],
     * urut dari SPK paling baru supaya DEMO0001 = SPK terbaru.
     */
    private function daftarContoh(): array
    {
        mt_srand(2026);
        $merk = [
            ['Toyota Avanza 1.3 G', '2021'], ['Toyota Innova Reborn 2.4 V', '2019'], ['Honda HRV 1.5 E CVT', '2019'], ['Honda Brio Satya E', '2020'],
            ['Mitsubishi Xpander Ultimate', '2022'], ['Daihatsu Xenia 1.3 R', '2017'], ['Suzuki Ertiga GX', '2020'], ['Toyota Fortuner 2.4 VRZ', '2021'],
            ['Honda CR-V 1.5 Turbo', '2020'], ['Mercedes-Benz C200', '2020'], ['Toyota Rush 1.5 S', '2019'], ['Daihatsu Terios R', '2021'],
            ['Nissan Livina VL', '2019'], ['Wuling Almaz', '2022'], ['Hyundai Creta Prime', '2023'], ['Toyota Yaris GR Sport', '2021'],
            ['Mazda CX-5 Elite', '2020'], ['Honda Jazz RS', '2018'], ['Toyota Calya G', '2020'], ['Suzuki XL7 Alpha', '2022'],
        ];
        $warna = ['Putih', 'Hitam', 'Silver', 'Abu Abu Metalik', 'Merah', 'Biru Tua', 'Putih Mutiara', 'Coklat'];
        $nama = [
            'PT Mustika Karya Anugrah', 'Antonius R.A.', 'Siti Rahmawati', 'Budi Santoso', 'Dewi Lestari', 'CV Sinar Jaya', 'Rina Marlina', 'Hendra Wijaya',
            'Agus Salim', 'Fitri Handayani', 'PT Cahaya Logistik', 'Yohanes Kurniawan', 'Maria Ulfa', 'Bambang Sutrisno', 'Lina Kartika', 'Rudi Hartono',
            'Sri Wahyuni', 'Teguh Prasetyo', 'Nurul Hidayah', 'PT Delta Sarana', 'Andreas Gunawan', 'Wulan Sari', 'Dimas Pratama', 'Yuliana Putri',
            'Fajar Nugroho', 'Ratna Dewi', 'Heru Saputra', 'Indah Permata', 'CV Maju Bersama', 'Joko Susilo', 'Kevin Tanoto', 'Lestari Ningsih',
            'Michael Halim', 'Nadia Safitri', 'Oki Setiawan', 'Putri Ayu', 'Rizky Ramadhan', 'Sinta Bella', 'Tono Sudarmo', 'Vivi Anggraini',
        ];
        $panel = ['Bumper Depan', 'Bumper Belakang', 'Kap Mesin', 'Fender Depan Kiri', 'Fender Depan Kanan', 'Pintu Depan Kiri', 'Pintu Depan Kanan',
            'Pintu Belakang Kiri', 'Pintu Belakang Kanan', 'Quarter Panel Kiri', 'Quarter Panel Kanan', 'Pintu Bagasi', 'Atap'];
        $ganti = ['Spion Kiri', 'Spion Kanan', 'Lampu Depan Kiri', 'Lampu Depan Kanan', 'Stop Lamp Kiri', 'Grill Depan', 'Handle Pintu Depan Kiri', 'Emblem Belakang'];
        $huruf = ['ABC', 'TKS', 'KLM', 'JPA', 'XYZ', 'DEF', 'CZL', 'RTY', 'NBV', 'QWE', 'UIO', 'PLK', 'MNB', 'HGF', 'SDA', 'ZXC', 'WER', 'TYU', 'GHJ', 'BNM'];

        // Tahap untuk 15 mobil yang sedang dikerjakan (null = menunggu, target belum diatur).
        $tahapProses = [null, 'bongkar', 'bongkar', 'ketok', 'ketok', 'ketok', 'dempul', 'dempul', 'cat', 'cat', 'cat', 'poles', 'poles', 'cuci', 'finishing'];
        $mulaiTahap = ['bongkar' => 0, 'ketok' => 1, 'dempul' => 3, 'cat' => 4, 'poles' => 6, 'cuci' => 7, 'finishing' => 7];
        $telatProses = [3, 6, 9, 12]; // indeks mobil proses yang lewat target

        $mobil = [];
        for ($m = 0; $m < 40; $m++) {
            [$mk, $th] = $merk[$m % count($merk)];
            $nopol = $m === 0 ? 'B 123 AWS' : 'B '.(1000 + mt_rand(0, 8999)).' '.$huruf[$m % count($huruf)];
            if ($m < 15) {
                $kode = $tahapProses[$m];
                $telat = in_array($m, $telatProses, true);
                $masuk = $kode ? $mulaiTahap[$kode] + mt_rand(0, 1) + ($telat ? 3 : 0) : 0;
            } elseif ($m < 25) {
                $kode = 'selesai';
                $telat = false;
                $masuk = 8 + mt_rand(0, 5);
            } else {
                $kode = 'keluar';
                $telat = $m % 4 === 0;
                $masuk = 15 + ($m - 25) * 5 + mt_rand(0, 3);
            }
            // Jumlah SPK per mobil: beberapa mobil 2 SPK, satu mobil 3 SPK (klaim berbeda, masuk bersamaan).
            $jumlahSpk = in_array($m, [0, 4, 17, 26, 30, 33], true) ? 2 : ($m === 36 ? 3 : 1);
            $mobil[] = compact('nopol', 'mk', 'th', 'kode', 'telat', 'masuk', 'jumlahSpk') + [
                'warna' => $warna[$m % count($warna)],
                'nama' => $nama[$m],
                'hp' => '0813'.str_pad((string) (11110001 + $m), 8, '0', STR_PAD_LEFT),
            ];
        }
        // B 123 AWS: sedang di tahap Cat, 2 SPK.
        $mobil[0]['kode'] = 'cat';
        $mobil[0]['masuk'] = 5;
        $mobil[8]['kode'] = null;
        $mobil[8]['masuk'] = 0;

        // Nomor SPK urut sesuai tanggal masuk (paling lama = nomor terkecil).
        usort($mobil, fn ($a, $b) => $b['masuk'] <=> $a['masuk']);
        $spk = [];
        $no = 75; // supaya B 123 AWS dapat SPK 112 & 113 (sesuai contoh)
        foreach ($mobil as $m) {
            for ($k = 0; $k < $m['jumlahSpk']; $k++) {
                $jenis = (mt_rand(1, 10) <= 7 || $k > 0) ? 'asuransi' : 'umum';
                $rusak = [];
                foreach ((array) array_rand(array_flip($panel), mt_rand(1, 3)) as $pn) {
                    $rusak[] = [$pn, 'perbaiki'];
                }
                if (mt_rand(1, 10) <= 5) {
                    $rusak[] = [$ganti[mt_rand(0, count($ganti) - 1)], 'ganti'];
                }
                // SPK kedua/ketiga di mobil yang sama sedikit tertinggal tahapnya.
                $kode = $m['kode'];
                if ($k > 0 && $kode && ! in_array($kode, ['selesai', 'keluar', 'bongkar'], true)) {
                    $kode = 'ketok';
                }
                $spk[] = [$no++, $m['nopol'], $m['mk'], $m['warna'], $m['th'], $m['nama'], $m['hp'], $jenis, $m['masuk'], $kode, $m['telat'], $rusak];
            }
        }

        return array_reverse($spk);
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

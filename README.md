# Web Cek Progres Perbaikan Mobil · Auto Look

Aplikasi web untuk bengkel body repair **Auto Look** (rekanan asuransi Aswata, juga menerima pengerjaan umum/non-asuransi).

Tujuannya:
- customer bisa **cek sendiri progres mobilnya** lewat HP, jadi SA tidak kewalahan dengan WA/telepon;
- staf bengkel cukup **update tahap dari HP** (ganti monitoring kertas);
- kepala bengkel bisa **menetapkan target per tahap** dan melihat **tahap mana yang paling sering molor**.

> Versi 1. Belum termasuk purchasing, gudang/spare part, checklist tanda terima, dan rekap panel tukang mingguan (rencana versi 2).

---

## Alur kerja

```
Klaim → Surveyor terbitkan Taksasi Order (TO) di Merimen
      → Driver buat tanda terima + foto mobil
      → SA cek kerusakan, buat SPK + estimasi awal           (menu "+ SPK Baru")
      → Kepala bengkel cek ulang, revisi kerusakan,
        tetapkan estimasi final + target tanggal per tahap   (tombol "Atur Target")
      → 8 tahap: Bongkar → Ketok → Dempul → Cat → Poles → Cuci → Finishing → Selesai
        (foto wajib saat menyelesaikan Dempul dan Finishing, termasuk foto part yang diganti)
      → Customer dihubungi, bayar OR, tanda tangan surat puas, mobil keluar
```

## Fitur

| Untuk | Fitur |
|---|---|
| **Customer** (tanpa login) | Masukkan No. Polisi + No. SPK, atau buka link dari SA. Melihat: progres %, estimasi selesai, timeline 8 tahap dengan target & tanggal aktual, kabar terbaru, foto pengerjaan, rincian kerusakan, tombol WhatsApp ke SA. Pengerjaan umum: bisa menyetujui estimasi biaya. |
| **Semua staf** (login) | Dashboard mobil per tahap (kartu bertanda merah = telat), menu **Kendaraan** (cari no polisi → data mobil & pemilik + tabel semua klaim: No TO, No SPK, tgl masuk, tahap, status), update tahap dari HP, upload foto (bisa langsung dari kamera), tulis catatan untuk customer. Semua tercatat siapa & kapan. Bila tahap lewat target, **wajib pilih alasan keterlambatan**. |
| **SA** | Buat/ubah SPK (data mobil cukup diisi sekali; no polisi lama otomatis terisi), data TO (1 TO = 1 SPK; klaim lain untuk mobil yang sama dibuat SPK baru), kerusakan per panel, estimasi biaya (umum). Tombol **Salin link** dan **Kirim link via WA** ke customer. Catat mobil keluar (OR lunas + surat puas). |
| **Kepala bengkel** | Revisi kerusakan, tetapkan estimasi final & target tanggal per tahap (ada tombol isi otomatis). **Laporan**: durasi aktual vs target per tahap, % telat, tahap paling sering molor, alasan keterlambatan terbanyak, mobil selesai estimasi vs aktual. |
| **Admin** | Semua di atas + kelola pengguna, alasan keterlambatan, daftar asuransi, lama standar tiap tahap. |

---

## Cara menjalankan di laptop Windows

### Yang perlu dipasang (sekali saja)

1. **XAMPP** dengan PHP 8.2 atau lebih baru — https://www.apachefriends.org
   - Buka *XAMPP Control Panel*, klik **Start** pada **MySQL**.
   - Pastikan perintah `php` bisa dipakai di Command Prompt. Kalau belum: tambahkan `C:\xampp\php` ke *Environment Variables → Path*.
   - Buka `C:\xampp\php\php.ini`, pastikan baris berikut **tidak** diawali titik koma (`;`): `extension=fileinfo`, `extension=pdo_mysql`, `extension=zip`, `extension=intl`. Simpan.
2. **Composer** — https://getcomposer.org/Composer-Setup.exe
3. **Git** (opsional, untuk mengambil kode) — https://git-scm.com

### Ambil kode

```bat
cd D:\
git clone https://github.com/yusufpras23/reparasi-online.git
cd reparasi-online
```
(atau di GitHub klik **Code → Download ZIP**, lalu ekstrak)

### Setup pertama kali

Klik dua kali **`setup-windows.bat`**. Skrip ini akan:
memasang library, membuat file `.env`, membuat database `reparasi_online` di MySQL, membuat tabel + **data contoh**, dan menyiapkan folder foto.

> Password MySQL XAMPP bawaan kosong. Kalau Anda memakai password, ubah `DB_PASSWORD=` di file `.env` lalu jalankan ulang setup.

### Menjalankan

Klik dua kali **`jalankan.bat`**, biarkan jendelanya terbuka, lalu buka browser:

- Halaman customer: http://127.0.0.1:8000
- Panel staf: http://127.0.0.1:8000/login

**Akun contoh** (password semua: `password`):

| Username | Peran |
|---|---|
| `admin` | Admin |
| `sa` | Service Advisor |
| `kabeng` | Kepala Bengkel |
| `staf` | Staf / Mekanik |

**Data contoh:** 40 mobil (15 sedang dikerjakan, 10 siap diambil, 15 sudah diambil), 48 SPK. Beberapa mobil punya lebih dari 1 SPK dengan nomor urut, mis. `B 123 AWS` punya SPK 112 & 113. Untuk mengulang data contoh dari awal, klik dua kali **`reset-data-contoh.bat`** (semua data yang ada akan dihapus).

**Coba sebagai customer:** No. Polisi `B 123 AWS` + No. SPK `112`, atau buka http://127.0.0.1:8000/progres/DEMO0001

### Mencoba dari HP (satu jaringan WiFi dengan laptop)

1. Di laptop, buka Command Prompt, ketik `ipconfig`, catat **IPv4 Address** (mis. `192.168.1.10`).
2. Di HP buka `http://192.168.1.10:8000`.
3. Kalau tidak bisa dibuka, izinkan PHP di *Windows Defender Firewall* (jaringan Private).

Agar link yang disalin untuk customer memakai alamat yang benar, ubah `APP_URL` di `.env` (mis. `APP_URL=http://192.168.1.10:8000`).

### Mengulang data contoh dari awal

```bat
php artisan migrate:fresh --seed
```
⚠️ Perintah ini **menghapus semua data** di database lalu mengisi ulang data contoh. Jangan dipakai bila sudah berisi data asli.

### Mengosongkan data contoh untuk mulai pakai sungguhan

```bat
php artisan migrate:fresh
php artisan db:seed --class=MasterSeeder
php artisan tinker
>>> App\Models\User::create(['name'=>'Nama Anda','username'=>'admin','role'=>'admin','password'=>'ganti-password']);
```

---

## Catatan teknis

- Laravel 12 (PHP 8.2+), MySQL, Blade + Tailwind CSS 4 + Alpine.js.
- File CSS/JS sudah jadi (`public/build`) ikut disimpan di repo, jadi **Node.js tidak wajib** untuk menjalankan. Bila mengubah tampilan: `npm install` lalu `npm run build` (atau `npm run dev` selama mengedit).
- Foto disimpan di `storage/app/public/foto/{id SPK}` (maks 8 MB per foto). Bila upload foto besar dari HP gagal, naikkan `upload_max_filesize` dan `post_max_size` di `php.ini` (mis. `20M`/`60M`).
- Uji otomatis: `php artisan test`.

### Struktur tabel

| Tabel | Isi |
|---|---|
| `users` | Pengguna + peran (admin, sa, kepala_bengkel, staf) |
| `customers` | Pemilik / customer |
| `kendaraans` | Data mobil (no polisi unik, ditulis sekali) |
| `jenis_asuransis` | Asuransi rekanan (Aswata, dll) |
| `taksasi_orders` | TO: no TO (unik), no LKS, surveyor, cabang, tgl survey, tgl terbit, berlaku sampai, OR. **Satu TO = satu SPK**; satu mobil bisa punya banyak TO |
| `perbaikans` | SPK (**satu mobil bisa punya banyak SPK**): jenis (asuransi/umum), TO, SA, estimasi awal & final, tahap sekarang, status, kode akses customer, estimasi biaya & persetujuan |
| `kerusakans` | Kerusakan per panel (perbaiki/ganti), sumber: TO / SA / kepala bengkel |
| `tahaps` | Master 8 tahap (+ wajib foto, lama standar) |
| `target_tahaps` | Target tanggal + aktual mulai/selesai per tahap per SPK |
| `log_progres` | Riwayat: siapa, kapan, catatan untuk customer, alasan terlambat |
| `alasan_keterlambatans` | Master alasan keterlambatan |
| `fotos` | Foto: serah terima / dempul / finishing / part diganti / lainnya |

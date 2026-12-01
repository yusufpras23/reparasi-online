<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel inti untuk alur perbaikan body repair Auto Look.
 *
 * Alur singkat:
 * klaim -> Taksasi Order (TO) -> tanda terima + foto -> SPK (estimasi awal)
 * -> kepala bengkel tetapkan estimasi final + target per tahap
 * -> 8 tahap pengerjaan -> mobil keluar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        // Data mobil cukup ditulis sekali, dipakai ulang di SPK berikutnya.
        Schema::create('kendaraans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('no_polisi', 20)->unique();
            $table->string('merk_tipe')->nullable();
            $table->string('tahun', 4)->nullable();
            $table->string('warna')->nullable();
            $table->string('no_rangka')->nullable();
            $table->string('no_mesin')->nullable();
            $table->timestamps();
        });

        Schema::create('jenis_asuransis', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        // Master 8 tahap pengerjaan.
        Schema::create('tahaps', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('urutan');
            $table->string('nama', 50);
            $table->string('kode', 30)->unique();
            $table->boolean('wajib_foto')->default(false);
            $table->unsignedTinyInteger('default_hari')->default(1); // untuk isi target otomatis
            $table->timestamps();
        });

        Schema::create('alasan_keterlambatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // SPK = Surat Perintah Kerja (satu per kedatangan mobil).
        Schema::create('perbaikans', function (Blueprint $table) {
            $table->id();
            $table->string('no_spk', 30)->unique();
            $table->foreignId('kendaraan_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jenis_pengerjaan', 10)->default('asuransi'); // asuransi | umum
            $table->foreignId('sa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tgl_masuk');
            $table->date('estimasi_selesai_awal')->nullable();   // ditulis SA
            $table->date('estimasi_selesai_final')->nullable();  // ditetapkan kepala bengkel
            $table->foreignId('estimasi_final_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tahap_id')->nullable()->constrained()->nullOnDelete(); // tahap sekarang
            $table->string('status', 20)->default('menunggu'); // menunggu | proses | selesai | keluar
            $table->string('kode_akses', 12)->unique(); // untuk link customer
            $table->unsignedBigInteger('estimasi_biaya')->nullable(); // khusus pengerjaan umum
            $table->timestamp('disetujui_customer_at')->nullable();
            $table->text('catatan')->nullable(); // catatan internal
            $table->timestamp('tgl_keluar')->nullable();
            $table->timestamps();
        });

        // Surat Permintaan Estimasi dari surveyor asuransi (diterbitkan di Merimen).
        // Satu SPK bisa punya lebih dari satu TO (mis. TO awal + TO tambahan),
        // dan satu mobil bisa punya banyak SPK & TO dari waktu ke waktu.
        Schema::create('taksasi_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_asuransi_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('perbaikan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('kendaraan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('no_to', 50);
            $table->string('no_lks', 60)->nullable();
            $table->string('surveyor')->nullable();
            $table->string('cabang')->nullable();
            $table->date('tgl_survey')->nullable();
            $table->date('tgl_terbit')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->unsignedBigInteger('nilai_or')->default(0); // Own Risk / risiko sendiri (Rp)
            $table->timestamps();
        });

        // Kerusakan per panel. Asuransi: dari TO. Umum: diisi SA. Bisa direvisi kepala bengkel.
        Schema::create('kerusakans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perbaikan_id')->constrained()->cascadeOnDelete();
            $table->string('panel');
            $table->string('tindakan', 10)->default('perbaiki'); // perbaiki | ganti
            $table->string('sumber', 20)->default('sa'); // to | sa | kepala_bengkel
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Target & aktual per tahap untuk satu SPK.
        Schema::create('target_tahaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perbaikan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tahap_id')->constrained()->cascadeOnDelete();
            $table->date('target_selesai')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
            $table->unique(['perbaikan_id', 'tahap_id']);
        });

        Schema::create('log_progres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perbaikan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tahap_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 30); // pindah_tahap | catatan | target | keluar
            $table->text('catatan_customer')->nullable(); // tampil di halaman customer
            $table->foreignId('alasan_keterlambatan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('keterangan_terlambat')->nullable();
            $table->timestamps();
        });

        Schema::create('fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perbaikan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tahap_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jenis', 20); // serah_terima | dempul | finishing | part_diganti | lainnya
            $table->string('path');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['fotos', 'log_progres', 'target_tahaps', 'kerusakans', 'taksasi_orders', 'perbaikans',
            'alasan_keterlambatans', 'tahaps', 'jenis_asuransis', 'kendaraans', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

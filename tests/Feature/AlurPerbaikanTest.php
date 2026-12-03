<?php

namespace Tests\Feature;

use App\Models\AlasanKeterlambatan;
use App\Models\JenisAsuransi;
use App\Models\Perbaikan;
use App\Models\Tahap;
use App\Models\TaksasiOrder;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurPerbaikanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterSeeder::class);
        Storage::fake('public');
    }

    private function buatSpk(User $user, array $ubah = []): Perbaikan
    {
        $this->actingAs($user)->post(route('spk.store'), array_merge([
            'jenis_pengerjaan' => 'asuransi',
            'no_spk' => '39907',
            'tgl_masuk' => now()->toDateString(),
            'no_polisi' => 'b1377czl',
            'merk_tipe' => 'Honda HRV',
            'nama_customer' => 'Budi',
            'no_hp' => '0811111111',
            'jenis_asuransi_id' => JenisAsuransi::first()->id,
            'no_to' => '3353788',
            'nilai_or' => 300000,
            'kerusakan' => [
                ['panel' => 'Bumper Depan', 'tindakan' => 'perbaiki'],
                ['panel' => 'Spion LH', 'tindakan' => 'ganti'],
            ],
            'foto_serah_terima' => [UploadedFile::fake()->image('a.jpg')],
        ], $ubah))->assertSessionHasNoErrors()->assertRedirect();

        return Perbaikan::latest('id')->first();
    }

    private function tahap(string $kode): Tahap
    {
        return Tahap::where('kode', $kode)->first();
    }

    public function test_sa_membuat_spk_dan_customer_bisa_cek_dengan_nopol_dan_spk(): void
    {
        $sa = User::factory()->role('sa')->create();
        $p = $this->buatSpk($sa);

        $this->assertSame('B 1377 CZL', $p->kendaraan->no_polisi);
        $this->assertCount(8, $p->targetTahaps);
        $this->assertCount(2, $p->kerusakans);
        $this->assertSame(1, $p->fotos()->where('jenis', 'serah_terima')->count());

        auth()->logout();
        $this->post(route('customer.cari'), ['no_polisi' => 'B 1377CZL', 'no_spk' => '39907'])
            ->assertRedirect(route('customer.progres', $p->kode_akses));
        $this->post(route('customer.cari'), ['no_polisi' => 'B 9999 XX', 'no_spk' => '39907'])
            ->assertSessionHasErrors('no_spk');
        $this->get(route('customer.progres', $p->kode_akses))->assertOk()->assertSee('B 1377 CZL')->assertSee('Bongkar');
    }

    public function test_staf_tidak_boleh_buat_spk_atau_atur_target(): void
    {
        $staf = User::factory()->create();
        $sa = User::factory()->role('sa')->create();
        $p = $this->buatSpk($sa);

        $this->actingAs($staf)->get(route('spk.create'))->assertForbidden();
        $this->actingAs($staf)->get(route('target.edit', $p))->assertForbidden();
        $this->actingAs($sa)->get(route('laporan'))->assertForbidden();
        $this->actingAs($staf)->get(route('spk.show', $p))->assertOk();
    }

    public function test_kepala_bengkel_atur_target_dan_revisi_kerusakan(): void
    {
        $kabeng = User::factory()->role('kepala_bengkel')->create();
        $p = $this->buatSpk($kabeng);
        $target = Tahap::urut()->reject->isSelesai()->mapWithKeys(fn ($t) => [$t->id => now()->addDays($t->urutan)->toDateString()])->all();

        $this->actingAs($kabeng)->put(route('target.update', $p), [
            'estimasi_selesai_final' => now()->addDays(8)->toDateString(),
            'target' => $target,
            'kerusakan' => [['panel' => 'Bumper Depan', 'tindakan' => 'ganti', 'sumber' => 'to'], ['panel' => 'Kap Mesin', 'tindakan' => 'perbaiki']],
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertTrue($p->estimasi_selesai_final->isSameDay(now()->addDays(8)));
        $this->assertSame('kepala_bengkel', $p->kerusakans()->where('panel', 'Kap Mesin')->value('sumber'));
        $this->assertTrue($p->targetUntuk($this->tahap('selesai'))->target_selesai->isSameDay(now()->addDays(8)));
    }

    public function test_pindah_tahap_tercatat_siapa_dan_kapan(): void
    {
        $sa = User::factory()->role('sa')->create();
        $staf = User::factory()->create();
        $p = $this->buatSpk($sa);

        $this->actingAs($staf)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('bongkar')->id])->assertSessionHasNoErrors();
        $this->actingAs($staf)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('ketok')->id])->assertSessionHasNoErrors();

        $p->refresh()->load('targetTahaps');
        $this->assertSame('proses', $p->status);
        $this->assertSame($this->tahap('ketok')->id, $p->tahap_id);
        $this->assertNotNull($p->targetUntuk($this->tahap('bongkar'))->selesai_at);
        $this->assertNotNull($p->targetUntuk($this->tahap('ketok'))->mulai_at);
        $this->assertSame($staf->id, $p->logs()->where('aksi', 'pindah_tahap')->first()->user_id);
    }

    public function test_lewat_target_wajib_pilih_alasan(): void
    {
        $sa = User::factory()->role('sa')->create();
        $p = $this->buatSpk($sa);
        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('bongkar')->id]);
        $p->targetTahaps()->where('tahap_id', $this->tahap('bongkar')->id)->update(['target_selesai' => now()->subDays(2)->toDateString()]);

        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('ketok')->id])
            ->assertSessionHasErrors('alasan_keterlambatan_id');

        $alasan = AlasanKeterlambatan::first();
        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('ketok')->id, 'alasan_keterlambatan_id' => $alasan->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($alasan->id, $p->logs()->latest('id')->first()->alasan_keterlambatan_id);
    }

    public function test_foto_wajib_saat_selesai_dempul_dan_finishing(): void
    {
        $sa = User::factory()->role('sa')->create();
        $p = $this->buatSpk($sa);
        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('dempul')->id]);

        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('cat')->id])
            ->assertSessionHasErrors('foto');

        $this->actingAs($sa)->post(route('progres.tahap', $p), [
            'tahap_id' => $this->tahap('cat')->id,
            'foto' => [UploadedFile::fake()->image('d.jpg')],
            'foto_jenis' => ['dempul'],
        ])->assertSessionHasNoErrors();

        // Finishing: ada part diganti (Spion LH) => wajib foto finishing + part diganti.
        $this->actingAs($sa)->post(route('progres.tahap', $p), ['tahap_id' => $this->tahap('finishing')->id]);
        $this->actingAs($sa)->post(route('progres.tahap', $p), [
            'tahap_id' => $this->tahap('selesai')->id,
            'foto' => [UploadedFile::fake()->image('f.jpg')],
            'foto_jenis' => ['finishing'],
        ])->assertSessionHasErrors('foto');

        $this->actingAs($sa)->post(route('progres.tahap', $p), [
            'tahap_id' => $this->tahap('selesai')->id,
            'foto' => [UploadedFile::fake()->image('f.jpg'), UploadedFile::fake()->image('p.jpg')],
            'foto_jenis' => ['finishing', 'part_diganti'],
        ])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $p->refresh()->status);

        // Mobil keluar: OR dibayar & surat puas.
        $this->actingAs($sa)->post(route('spk.keluar', $p), ['surat_puas' => '1'])->assertSessionHasErrors('or_lunas');
        $this->actingAs($sa)->post(route('spk.keluar', $p), ['surat_puas' => '1', 'or_lunas' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('keluar', $p->refresh()->status);
    }

    public function test_customer_umum_bisa_setujui_estimasi_biaya(): void
    {
        $sa = User::factory()->role('sa')->create();
        $p = $this->buatSpk($sa, ['jenis_pengerjaan' => 'umum', 'jenis_asuransi_id' => null, 'no_to' => null, 'estimasi_biaya' => 1500000, 'no_spk' => '50001']);
        $this->assertNull($p->taksasiOrder);

        auth()->logout();
        $this->get(route('customer.progres', $p->kode_akses))->assertSee('Rp 1.500.000');
        $this->post(route('customer.setuju', $p->kode_akses))->assertRedirect();
        $this->assertNotNull($p->refresh()->disetujui_customer_at);
    }

    public function test_satu_to_satu_spk_dan_satu_mobil_bisa_banyak_to_spk(): void
    {
        $sa = User::factory()->role('sa')->create();

        $p1 = $this->buatSpk($sa, ['no_to' => 'TO-1']);
        $this->assertSame('TO-1', $p1->taksasiOrder->no_to);
        $this->assertSame(300000, $p1->nilaiOr());

        // Ubah SPK: TO tetap satu, hanya diperbarui.
        $this->actingAs($sa)->put(route('spk.update', $p1), [
            'jenis_pengerjaan' => 'asuransi', 'no_spk' => '39907', 'tgl_masuk' => now()->toDateString(),
            'no_polisi' => 'B 1377 CZL', 'merk_tipe' => 'Honda HRV', 'nama_customer' => 'Budi',
            'jenis_asuransi_id' => JenisAsuransi::first()->id, 'no_to' => 'TO-1A',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, TaksasiOrder::where('perbaikan_id', $p1->id)->count());
        $this->assertSame('TO-1A', $p1->refresh()->taksasiOrder->no_to);

        // TO yang sama tidak boleh dipakai di SPK lain.
        $this->actingAs($sa)->post(route('spk.store'), [
            'jenis_pengerjaan' => 'asuransi', 'no_spk' => '40001', 'tgl_masuk' => now()->toDateString(),
            'no_polisi' => 'B 1377 CZL', 'merk_tipe' => 'Honda HRV', 'nama_customer' => 'Budi',
            'jenis_asuransi_id' => JenisAsuransi::first()->id, 'no_to' => 'TO-1A',
        ])->assertSessionHasErrors(['no_to' => 'Nomor TO TO-1A sudah dipakai SPK lain. Satu TO hanya untuk satu SPK.']);

        // No SPK tidak boleh dobel.
        $this->actingAs($sa)->post(route('spk.store'), [
            'jenis_pengerjaan' => 'umum', 'no_spk' => '39907', 'tgl_masuk' => now()->toDateString(),
            'no_polisi' => 'B 9999 XX', 'merk_tipe' => 'Toyota', 'nama_customer' => 'Ani',
        ])->assertSessionHasErrors(['no_spk' => 'Nomor SPK 39907 sudah dipakai SPK lain.']);

        // Di database juga dijaga: no TO & no polisi tidak bisa dobel.
        $this->assertThrows(fn () => TaksasiOrder::create(['kendaraan_id' => $p1->kendaraan_id, 'jenis_asuransi_id' => JenisAsuransi::first()->id, 'no_to' => 'TO-1A']),
            \Illuminate\Database\UniqueConstraintViolationException::class);
        $this->assertThrows(fn () => \App\Models\Kendaraan::create(['no_polisi' => 'b1377czl', 'merk_tipe' => 'x']),
            \Illuminate\Database\UniqueConstraintViolationException::class);

        // Klaim lain untuk mobil yang sama = TO baru + SPK baru; data mobil dipakai ulang.
        $p2 = $this->buatSpk($sa, ['no_spk' => '40001', 'no_polisi' => 'B1377CZL', 'no_to' => 'TO-2']);
        $this->assertSame($p1->kendaraan_id, $p2->kendaraan_id);
        $this->assertCount(2, $p1->kendaraan->taksasiOrders);
        $this->assertCount(2, $p1->kendaraan->perbaikans);

        // Halaman kendaraan: satu mobil, tabel semua klaim.
        $this->actingAs($sa)->get(route('kendaraan.index', ['q' => 'b1377']))->assertSee('B 1377 CZL')->assertSee('2 klaim');
        // Ketik tanpa spasi / huruf kecil / sebagian tetap ketemu.
        $this->actingAs($sa)->get(route('kendaraan.index', ['q' => '1377czl']))->assertSee('B 1377 CZL');
        $this->actingAs($sa)->get(route('spk.index', ['q' => 'B1377CZL', 'status' => 'semua']))->assertSee('B 1377 CZL');
        $this->post(route('customer.cari'), ['no_polisi' => ' b1377czl ', 'no_spk' => '40001'])->assertRedirect();
        $this->actingAs($sa)->get(route('kendaraan.show', $p1->kendaraan_id))
            ->assertSeeInOrder(['TO-2', '40001', 'TO-1A', '39907']);
        auth()->logout();
        $this->get(route('customer.progres', $p2->kode_akses))->assertSee('SPK 39907');
        $this->post(route('customer.cari'), ['no_polisi' => 'B 1377 CZL', 'no_spk' => '40001'])
            ->assertRedirect(route('customer.progres', $p2->kode_akses));
    }

    public function test_spk_satu_mobil_dikerjakan_bersama(): void
    {
        $sa = User::factory()->role('sa')->create();
        $kabeng = User::factory()->role('kepala_bengkel')->create();
        $staf = User::factory()->create();
        $p1 = $this->buatSpk($sa, ['no_spk' => '112', 'no_to' => 'TO-1']);

        // Kepala bengkel atur target di SPK 112 & staf mulai bongkar.
        $target = Tahap::urut()->reject->isSelesai()->mapWithKeys(fn ($t) => [$t->id => now()->addDays($t->urutan)->toDateString()])->all();
        $this->actingAs($kabeng)->put(route('target.update', $p1), [
            'estimasi_selesai_final' => now()->addDays(8)->toDateString(), 'target' => $target,
            'kerusakan' => [['panel' => 'Bumper Depan', 'tindakan' => 'perbaiki']],
        ])->assertSessionHasNoErrors();
        $this->actingAs($staf)->post(route('progres.tahap', $p1), ['tahap_id' => $this->tahap('bongkar')->id])->assertSessionHasNoErrors();

        // SPK kedua untuk mobil yang sama otomatis ikut tahap & target SPK 112.
        $p2 = $this->buatSpk($sa, ['no_spk' => '113', 'no_to' => 'TO-2', 'kerusakan' => [['panel' => 'Pintu Belakang Kiri', 'tindakan' => 'perbaiki']]]);
        $p2->load('targetTahaps');
        $this->assertSame($this->tahap('bongkar')->id, $p2->tahap_id);
        $this->assertSame('proses', $p2->status);
        $this->assertTrue($p2->estimasi_selesai_final->isSameDay(now()->addDays(8)));
        $this->assertNotNull($p2->targetUntuk($this->tahap('bongkar'))->mulai_at);
        $this->assertEquals(['112', '113'], $p1->bareng()->pluck('no_spk')->all());

        // Update tahap sekali dari SPK 113 => keduanya pindah, tercatat di keduanya.
        $this->actingAs($staf)->post(route('progres.tahap', $p2), ['tahap_id' => $this->tahap('ketok')->id])
            ->assertSessionHasNoErrors()->assertSessionHas('ok', 'Tahap diperbarui ke Ketok untuk SPK 112 & 113.');
        foreach ([$p1, $p2] as $p) {
            $this->assertSame($this->tahap('ketok')->id, $p->refresh()->tahap_id);
            $this->assertSame(1, $p->logs()->where('aksi', 'pindah_tahap')->where('tahap_id', $this->tahap('ketok')->id)->count());
        }

        // Foto & catatan ikut ke semua SPK; hapus foto dari satu SPK menghapus semuanya.
        $this->actingAs($staf)->post(route('progres.foto', $p1), ['foto' => [UploadedFile::fake()->image('k.jpg')], 'jenis' => 'lainnya'])->assertSessionHasNoErrors();
        $this->assertSame(1, $p2->fotos()->where('jenis', 'lainnya')->count());
        $this->actingAs($staf)->post(route('progres.catatan', $p1), ['catatan_customer' => 'Sedang diketok.']);
        $this->assertSame(1, $p2->logs()->where('catatan_customer', 'Sedang diketok.')->count());
        $foto = $p1->fotos()->where('jenis', 'lainnya')->first();
        $this->actingAs($staf)->delete(route('progres.foto.hapus', $foto));
        $this->assertSame(0, $p2->fotos()->where('jenis', 'lainnya')->count());

        // Dashboard: 1 kartu untuk mobil ini; customer melihat kedua SPK.
        $this->actingAs($staf)->get(route('dashboard'))->assertSee('SPK 112 &amp; 113', false)->assertSee('2 SPK');
        auth()->logout();
        $this->get(route('customer.progres', $p2->kode_akses))->assertSee('SPK 112 &amp; 113', false)
            ->assertSee('Bumper Depan')->assertSee('Pintu Belakang Kiri');

        // Selesai lalu keluar sekali untuk semua SPK.
        $selesai = $this->tahap('selesai');
        foreach (['dempul', 'cat', 'poles', 'cuci', 'finishing'] as $kode) {
            $p1->refresh();
            $berkas = in_array($kode, ['cat', 'cuci'], true) ? ['foto' => [UploadedFile::fake()->image('f.jpg')], 'foto_jenis' => [$kode === 'cat' ? 'dempul' : 'lainnya']] : [];
            $this->actingAs($staf)->post(route('progres.tahap', $p1), ['tahap_id' => $this->tahap($kode)->id] + $berkas)->assertSessionHasNoErrors();
        }
        $this->actingAs($staf)->post(route('progres.tahap', $p1), ['tahap_id' => $selesai->id, 'foto' => [UploadedFile::fake()->image('g.jpg')], 'foto_jenis' => ['finishing']])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $p2->refresh()->status);
        $this->actingAs($sa)->post(route('spk.keluar', $p2), ['or_lunas' => 1, 'surat_puas' => 1])->assertSessionHasNoErrors();
        $this->assertSame('keluar', $p1->refresh()->status);
        $this->assertSame('keluar', $p2->refresh()->status);
    }

    public function test_dashboard_dan_laporan_tampil(): void
    {
        $this->seed();
        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Lewat Target')->assertSee('Telat');
        $this->actingAs($admin)->get(route('laporan'))->assertOk()->assertSee('Per Tahap');
        $this->actingAs($admin)->get(route('master'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
    }

    public function test_login_dan_user_nonaktif_ditolak(): void
    {
        User::factory()->create(['username' => 'andi', 'password' => 'rahasia']);
        User::factory()->create(['username' => 'budi', 'password' => 'rahasia', 'aktif' => false]);

        $this->post(route('login'), ['username' => 'budi', 'password' => 'rahasia'])->assertSessionHasErrors('username');
        $this->post(route('login'), ['username' => 'andi', 'password' => 'rahasia'])->assertRedirect(route('dashboard'));
    }
}

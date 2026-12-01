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
        ])->assertSessionHasErrors('no_to');

        // Klaim lain untuk mobil yang sama = TO baru + SPK baru; data mobil dipakai ulang.
        $p2 = $this->buatSpk($sa, ['no_spk' => '40001', 'no_polisi' => 'B1377CZL', 'no_to' => 'TO-2']);
        $this->assertSame($p1->kendaraan_id, $p2->kendaraan_id);
        $this->assertCount(2, $p1->kendaraan->taksasiOrders);
        $this->assertCount(2, $p1->kendaraan->perbaikans);

        // Halaman kendaraan: satu mobil, tabel semua klaim.
        $this->actingAs($sa)->get(route('kendaraan.index', ['q' => 'b1377']))->assertSee('B 1377 CZL')->assertSee('2 klaim');
        $this->actingAs($sa)->get(route('kendaraan.show', $p1->kendaraan_id))
            ->assertSeeInOrder(['TO-2', '40001', 'TO-1A', '39907']);
        auth()->logout();
        $this->get(route('customer.progres', $p2->kode_akses))->assertSee('SPK 39907');
        $this->post(route('customer.cari'), ['no_polisi' => 'B 1377 CZL', 'no_spk' => '40001'])
            ->assertRedirect(route('customer.progres', $p2->kode_akses));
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

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JenisAsuransi;
use App\Models\Kendaraan;
use App\Models\Perbaikan;
use App\Models\Tahap;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PerbaikanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status', 'aktif');

        $data = Perbaikan::with(['kendaraan', 'customer', 'tahap', 'targetTahaps'])
            ->when($q, function ($query) use ($q) {
                $nopol = Kendaraan::normalisasiNoPolisi($q);
                $query->where(fn ($w) => $w->where('no_spk', 'like', "%{$q}%")
                    ->orWhereHas('kendaraan', fn ($k) => $k->where('no_polisi', 'like', "%{$nopol}%")->orWhereRaw("REPLACE(no_polisi, ' ', '') LIKE ?", ['%'.str_replace(' ', '', strtoupper($q)).'%'])->orWhere('merk_tipe', 'like', "%{$q}%"))
                    ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$q}%")));
            })
            ->when($status === 'aktif', fn ($w) => $w->whereIn('status', ['menunggu', 'proses', 'selesai']))
            ->when(in_array($status, array_keys(Perbaikan::STATUS)), fn ($w) => $w->where('status', $status))
            ->latest('tgl_masuk')->latest('id')
            ->paginate(20)->withQueryString();

        return view('staf.spk.index', compact('data', 'q', 'status'));
    }

    public function create()
    {
        return view('staf.spk.form', $this->dataForm(new Perbaikan([
            'jenis_pengerjaan' => 'asuransi',
            'tgl_masuk' => now(),
            'sa_id' => auth()->user()->role === 'sa' ? auth()->id() : null,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $perbaikan = DB::transaction(function () use ($data, $request) {
            $p = new Perbaikan;
            $this->simpan($p, $data);

            foreach ($request->file('foto_serah_terima', []) as $file) {
                $p->fotos()->create([
                    'user_id' => auth()->id(),
                    'jenis' => 'serah_terima',
                    'path' => $file->store("foto/{$p->id}", 'public'),
                ]);
            }

            $p->logs()->create([
                'user_id' => auth()->id(),
                'aksi' => 'catatan',
                'catatan_customer' => 'Mobil diterima di bengkel Auto Look dan sedang menunggu pengecekan.',
            ]);

            $this->ikutiSpkBareng($p);

            return $p;
        });

        return redirect()->route('spk.show', $perbaikan)->with('ok', 'SPK berhasil dibuat.');
    }

    public function show(Perbaikan $perbaikan)
    {
        $perbaikan->load(['kendaraan', 'customer', 'sa', 'tahap', 'targetTahaps', 'kerusakans', 'fotos.user', 'fotos.tahap',
            'taksasiOrder.jenisAsuransi', 'logs.user', 'logs.tahap', 'logs.alasan']);

        return view('staf.spk.show', ['p' => $perbaikan, 'tahaps' => Tahap::urut()]);
    }

    public function edit(Perbaikan $perbaikan)
    {
        $perbaikan->load(['kendaraan', 'customer', 'taksasiOrder', 'kerusakans']);

        return view('staf.spk.form', $this->dataForm($perbaikan));
    }

    public function update(Request $request, Perbaikan $perbaikan)
    {
        $data = $this->validasi($request, $perbaikan);
        DB::transaction(fn () => $this->simpan($perbaikan, $data));

        return redirect()->route('spk.show', $perbaikan)->with('ok', 'SPK berhasil diperbarui.');
    }

    /** Mobil diambil customer: OR sudah dibayar & surat puas ditandatangani. */
    public function keluar(Request $request, Perbaikan $perbaikan)
    {
        abort_unless($perbaikan->status === 'selesai', 422, 'Mobil belum di tahap Selesai.');
        // Mobil keluar bersama semua SPK-nya.
        $grup = $perbaikan->bareng()->where('status', '!=', 'keluar')->values();
        abort_if($grup->contains(fn ($x) => $x->status !== 'selesai'), 422, 'Masih ada SPK mobil ini yang belum selesai.');
        $request->validate([
            'or_lunas' => $grup->contains(fn ($x) => $x->isAsuransi()) ? 'accepted' : 'nullable',
            'surat_puas' => 'accepted',
        ], [
            'or_lunas.accepted' => 'Pastikan OR (risiko sendiri) sudah dibayar.',
            'surat_puas.accepted' => 'Pastikan surat puas sudah ditandatangani customer.',
        ]);

        foreach ($grup as $p) {
            $p->update(['status' => 'keluar', 'tgl_keluar' => now()]);
            $p->logs()->create([
                'user_id' => auth()->id(),
                'aksi' => 'keluar',
                'catatan_customer' => 'Mobil sudah diserahkan kembali ke customer. Terima kasih telah mempercayakan perbaikan ke Auto Look.',
            ]);
        }

        return back()->with('ok', 'Mobil dicatat sudah keluar.');
    }

    /** Cari data mobil lama berdasarkan no polisi (untuk isi otomatis form SPK). */
    public function cariKendaraan(Request $request)
    {
        $k = Kendaraan::with('customer')
            ->where('no_polisi', Kendaraan::normalisasiNoPolisi($request->query('no_polisi')))
            ->first();

        return response()->json($k);
    }

    // ---------------------------------------------------------------

    /**
     * SPK baru untuk mobil yang masih di bengkel dikerjakan bersama SPK yang sudah ada:
     * ikut tahap, status, estimasi final, dan target per tahapnya.
     */
    private function ikutiSpkBareng(Perbaikan $p): void
    {
        $acuan = Perbaikan::with('targetTahaps')->where('kendaraan_id', $p->kendaraan_id)
            ->whereKeyNot($p->id)->whereIn('status', ['menunggu', 'proses', 'selesai'])
            ->oldest('id')->first();
        if (! $acuan) {
            return;
        }

        $p->update([
            'tahap_id' => $acuan->tahap_id,
            'status' => $acuan->status,
            'estimasi_selesai_awal' => $acuan->estimasi_selesai_awal ?? $p->estimasi_selesai_awal,
            'estimasi_selesai_final' => $acuan->estimasi_selesai_final,
            'estimasi_final_oleh' => $acuan->estimasi_final_oleh,
        ]);
        foreach ($acuan->targetTahaps as $tt) {
            $p->targetTahaps()->updateOrCreate(['tahap_id' => $tt->tahap_id], $tt->only(['target_selesai', 'mulai_at', 'selesai_at']));
        }
    }

    private function dataForm(Perbaikan $p): array
    {
        return [
            'p' => $p,
            'asuransis' => JenisAsuransi::orderBy('nama')->get(),
            'sas' => User::where('aktif', true)->whereIn('role', ['sa', 'admin', 'kepala_bengkel'])->orderBy('name')->get(),
            'kerusakanAwal' => $p->exists
                ? $p->kerusakans->map->only(['panel', 'tindakan', 'sumber', 'keterangan'])->values()
                : collect(old('kerusakan', [])),
        ];
    }

    private function validasi(Request $request, ?Perbaikan $p = null): array
    {
        $asuransi = $request->input('jenis_pengerjaan') === 'asuransi';

        return $request->validate([
            'jenis_pengerjaan' => ['required', Rule::in(array_keys(Perbaikan::JENIS))],
            'no_spk' => ['required', 'string', 'max:30', Rule::unique('perbaikans', 'no_spk')->ignore($p?->id)],
            'tgl_masuk' => 'required|date',
            'sa_id' => 'nullable|exists:users,id',
            'estimasi_selesai_awal' => 'nullable|date|after_or_equal:tgl_masuk',
            'estimasi_biaya' => 'nullable|integer|min:0',
            'catatan' => 'nullable|string|max:2000',

            'no_polisi' => 'required|string|max:20',
            'merk_tipe' => 'required|string|max:100',
            'tahun' => 'nullable|digits:4',
            'warna' => 'nullable|string|max:50',
            'no_rangka' => 'nullable|string|max:50',
            'no_mesin' => 'nullable|string|max:50',

            'nama_customer' => 'required|string|max:100',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',

            // Satu TO = satu SPK.
            'jenis_asuransi_id' => [$asuransi ? 'required' : 'nullable', 'exists:jenis_asuransis,id'],
            'no_to' => [$asuransi ? 'required' : 'nullable', 'string', 'max:50',
                Rule::unique('taksasi_orders', 'no_to')->ignore($p?->taksasiOrder?->id)],
            'no_lks' => 'nullable|string|max:60',
            'surveyor' => 'nullable|string|max:100',
            'cabang' => 'nullable|string|max:100',
            'tgl_survey' => 'nullable|date',
            'tgl_terbit' => 'nullable|date',
            'berlaku_sampai' => 'nullable|date',
            'nilai_or' => 'nullable|integer|min:0',

            'kerusakan' => 'nullable|array',
            'kerusakan.*.panel' => 'required|string|max:100',
            'kerusakan.*.tindakan' => 'required|in:perbaiki,ganti',
            'kerusakan.*.sumber' => 'nullable|in:to,sa,kepala_bengkel',
            'kerusakan.*.keterangan' => 'nullable|string|max:255',

            'foto_serah_terima' => 'nullable|array|max:10',
            'foto_serah_terima.*' => 'image|max:8192',
        ], [
            'no_spk.unique' => 'Nomor SPK :input sudah dipakai SPK lain.',
            'no_to.unique' => 'Nomor TO :input sudah dipakai SPK lain. Satu TO hanya untuk satu SPK.',
        ], [
            'no_spk' => 'nomor SPK', 'no_polisi' => 'nomor polisi', 'merk_tipe' => 'merk/tipe',
            'nama_customer' => 'nama customer', 'jenis_asuransi_id' => 'asuransi', 'no_to' => 'nomor TO',
            'estimasi_selesai_awal' => 'estimasi selesai', 'kerusakan.*.panel' => 'nama panel',
            'foto_serah_terima.*' => 'foto serah terima',
        ]);
    }

    private function simpan(Perbaikan $p, array $data): void
    {
        $kendaraan = Kendaraan::firstOrNew(['no_polisi' => Kendaraan::normalisasiNoPolisi($data['no_polisi'])]);

        // Customer: pakai pemilik lama bila nama sama, kalau beda buat baru.
        // Saat ubah SPK: perbarui customer SPK itu sendiri.
        $customer = $p->customer
            ?? ($kendaraan->customer && strcasecmp($kendaraan->customer->nama, $data['nama_customer']) === 0
                ? $kendaraan->customer
                : new Customer);
        $customer->fill([
            'nama' => $data['nama_customer'],
            'no_hp' => $data['no_hp'] ?? $customer->no_hp,
            'alamat' => $data['alamat'] ?? $customer->alamat,
        ])->save();

        $kendaraan->fill([
            'customer_id' => $customer->id,
            'merk_tipe' => $data['merk_tipe'],
            'tahun' => $data['tahun'] ?? null,
            'warna' => $data['warna'] ?? null,
            'no_rangka' => $data['no_rangka'] ?? null,
            'no_mesin' => $data['no_mesin'] ?? null,
        ])->save();

        $p->fill([
            'no_spk' => trim($data['no_spk']),
            'jenis_pengerjaan' => $data['jenis_pengerjaan'],
            'kendaraan_id' => $kendaraan->id,
            'customer_id' => $customer->id,
            'sa_id' => $data['sa_id'] ?? null,
            'tgl_masuk' => $data['tgl_masuk'],
            'estimasi_selesai_awal' => $data['estimasi_selesai_awal'] ?? null,
            'estimasi_biaya' => $data['jenis_pengerjaan'] === 'umum' ? ($data['estimasi_biaya'] ?? null) : null,
            'catatan' => $data['catatan'] ?? null,
        ]);
        // Bila estimasi biaya berubah, persetujuan customer perlu diulang.
        if ($p->exists && $p->isDirty('estimasi_biaya')) {
            $p->disetujui_customer_at = null;
        }
        $p->save();

        $this->simpanTo($p, $kendaraan, $data);

        $sumberDefault = $data['jenis_pengerjaan'] === 'asuransi' ? 'to' : 'sa';
        self::gantiKerusakan($p, $data['kerusakan'] ?? [], $sumberDefault);
    }

    /** Simpan TO milik SPK (satu TO = satu SPK). Pengerjaan umum tidak punya TO. */
    private function simpanTo(Perbaikan $p, Kendaraan $kendaraan, array $data): void
    {
        if ($data['jenis_pengerjaan'] !== 'asuransi') {
            $p->taksasiOrder()->delete();

            return;
        }
        $p->taksasiOrder()->updateOrCreate([], [
            'kendaraan_id' => $kendaraan->id,
            'jenis_asuransi_id' => $data['jenis_asuransi_id'],
            'no_to' => $data['no_to'],
            'no_lks' => $data['no_lks'] ?? null,
            'surveyor' => $data['surveyor'] ?? null,
            'cabang' => $data['cabang'] ?? null,
            'tgl_survey' => $data['tgl_survey'] ?? null,
            'tgl_terbit' => $data['tgl_terbit'] ?? null,
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null,
            'nilai_or' => $data['nilai_or'] ?? 0,
        ]);
    }

    public static function gantiKerusakan(Perbaikan $p, array $rows, string $sumberDefault): void
    {
        $p->kerusakans()->delete();
        foreach ($rows as $row) {
            $p->kerusakans()->create([
                'panel' => $row['panel'],
                'tindakan' => $row['tindakan'],
                'sumber' => $row['sumber'] ?? $sumberDefault,
                'keterangan' => $row['keterangan'] ?? null,
            ]);
        }
    }
}

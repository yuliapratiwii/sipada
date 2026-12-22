<?php

use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\PenomoranService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;

beforeEach(function () {
    // Pastikan migrasi berjalan di database testing MySQL (sipada_test)
    Artisan::call('migrate:fresh');

    Pengaturan::setValue('kode_satker', '16740');
    Pengaturan::setValue('tahun_aktif', '2026');
    Pengaturan::setValue('digit_urut', '3');
    Pengaturan::setValue('format_surat_keluar', 'B-{urut}/{satker}/{kode_arsip}/{tahun}');
    Pengaturan::setValue('format_spd', '{urut}/{satker}/SPD/{kode_arsip}/{tahun}');

    $this->user = User::query()->create([
        'name' => 'Pegawai Uji',
        'email' => 'uji@bps16740.go.id',
        'nip' => '199901012022011001',
        'jabatan' => 'Statistisi',
        'golongan' => 'III/a',
        'aktif' => true,
        'password' => Hash::make('password'),
    ]);
});

test('tes konkurensi 50 proses paralel di MySQL menghasilkan 50 nomor unik berurutan tanpa celah', function () {
    $count = 50;
    $processes = [];

    for ($i = 0; $i < $count; $i++) {
        $process = new Process([
            PHP_BINARY,
            '-d', 'extension=intl',
            base_path('artisan'),
            'sipada:concurrent-issue',
            (string) $this->user->id,
            '--database=' . config('database.connections.mysql.database'),
        ], base_path());
        $process->start();
        $processes[] = $process;
    }

    $outputs = [];
    foreach ($processes as $process) {
        $process->wait();
        expect($process->isSuccessful())->toBeTrue('Process failed: ' . $process->getErrorOutput() . ' ' . $process->getOutput());
        $outputs[] = trim($process->getOutput());
    }

    expect($outputs)->toHaveCount(50);
    expect(array_unique($outputs))->toHaveCount(50);

    $urutList = SuratKeluar::query()
        ->where('tahun', 2026)
        ->orderBy('nomor_urut')
        ->pluck('nomor_urut')
        ->all();

    expect($urutList)->toBe(range(1, 50));
});

test('tes surat tugas dengan 5 pegawai menghasilkan 1 nomor surat tugas dan 5 nomor SPD unik dalam satu transaksi', function () {
    $service = app(PenomoranService::class);

    $users = User::factory()->count(5)->create();
    $peserta = [];
    foreach ($users as $i => $u) {
        $peserta[] = [
            'tipe_peserta' => 'PEGAWAI',
            'user_id' => $u->id,
            'nama_mitra' => $u->name,
            'jabatan' => 'Statistisi',
        ];
    }

    $suratTugas = $service->terbitkanSuratTugas([
        'jenis' => 'Translok',
        'sumber_anggaran' => 'DIPA',
        'mak' => '054.01.GG.2899.BMA.006.005.A.524113',
        'tugas' => 'Pengawasan Lapangan Sensus Ekonomi',
        'tujuan' => 'Kecamatan Lubuklinggau Timur I',
        'tanggal_surat' => '2026-04-10',
        'kode_arsip' => 'VS.350',
    ], $peserta, $this->user->id, '127.0.0.1');

    expect($suratTugas->suratKeluar->nomor_lengkap)->toBe('B-001/16740/VS.350/2026');
    expect($suratTugas->peserta)->toHaveCount(5);

    $spdList = $suratTugas->peserta->pluck('nomor_spd')->all();
    expect(array_unique($spdList))->toHaveCount(5);
    expect($spdList)->toBe([
        '001/16740/SPD/VS.350/2026',
        '002/16740/SPD/VS.350/2026',
        '003/16740/SPD/VS.350/2026',
        '004/16740/SPD/VS.350/2026',
        '005/16740/SPD/VS.350/2026',
    ]);
});

test('tes surat tugas campuran pegawai dan mitra hanya menerbitkan SPD untuk pegawai serta memisahkan baris mitra dengan nomor ST masing-masing', function () {
    $service = app(PenomoranService::class);
    $pegawai2 = User::factory()->create();

    $suratTugas = $service->terbitkanSuratTugas([
        'jenis' => 'Translok',
        'sumber_anggaran' => 'DIPA',
        'mak' => '054.01.GG.2899.BMA.006.005.A.524113',
        'tugas' => 'Pendataan Lapangan Campuran',
        'tujuan' => 'Kecamatan Lubuklinggau Barat I',
        'tanggal_surat' => '2026-04-12',
        'kode_arsip' => 'VS.350',
    ], [
        ['tipe_peserta' => 'PEGAWAI', 'user_id' => $this->user->id, 'nama_mitra' => 'Pegawai A', 'jabatan' => 'Statistisi'],
        ['tipe_peserta' => 'MITRA', 'nama_mitra' => 'Mitra B1', 'jabatan' => 'Mitra Statistik'],
        ['tipe_peserta' => 'MITRA', 'nama_mitra' => 'Mitra B2', 'jabatan' => 'Mitra Statistik'],
        ['tipe_peserta' => 'PEGAWAI', 'user_id' => $pegawai2->id, 'nama_mitra' => 'Pegawai C', 'jabatan' => 'Statistisi'],
    ], $this->user->id, '127.0.0.1');

    // Pegawai berada di 1 surat tugas dengan 2 SPD
    $pesertaPegawai = $suratTugas->peserta->values();
    expect($pesertaPegawai)->toHaveCount(2);
    expect($pesertaPegawai[0]->nomor_spd)->toBe('001/16740/SPD/VS.350/2026');
    expect($pesertaPegawai[1]->nomor_spd)->toBe('002/16740/SPD/VS.350/2026');

    // 2 Mitra dibuatkan 2 baris surat_tugas terpisah, masing-masing punya nomor surat tugas & no_urut, tanpa SPD
    $mitraTasks = \App\Models\SuratTugas::query()
        ->where('id', '!=', $suratTugas->id)
        ->with(['suratKeluar', 'peserta'])
        ->orderBy('no_urut')
        ->get();
    expect($mitraTasks)->toHaveCount(2);
    expect($mitraTasks[0]->no_urut)->toBe(2);
    expect($mitraTasks[1]->no_urut)->toBe(3);
    expect($mitraTasks[0]->suratKeluar)->not->toBeNull();
    expect($mitraTasks[1]->suratKeluar)->not->toBeNull();
    expect($mitraTasks[0]->suratKeluar->nomor_lengkap)->toBe('B-002/16740/VS.350/2026');
    expect($mitraTasks[1]->suratKeluar->nomor_lengkap)->toBe('B-003/16740/VS.350/2026');
    expect($mitraTasks[0]->peserta->first()->nomor_spd)->toBeNull();
    expect($mitraTasks[1]->peserta->first()->nomor_spd)->toBeNull();
});

test('tes nomor VOID tidak pernah terbit ulang', function () {
    $service = app(PenomoranService::class);

    $s1 = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.600',
        'perihal' => 'Surat 1',
        'tanggal_surat' => '2026-05-01',
    ], $this->user->id);

    $s2 = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.600',
        'perihal' => 'Surat 2',
        'tanggal_surat' => '2026-05-01',
    ], $this->user->id);

    $service->voidSuratKeluar($s2, 'Salah ketik perihal', $this->user->id);

    $s3 = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.600',
        'perihal' => 'Surat 3',
        'tanggal_surat' => '2026-05-01',
    ], $this->user->id);

    expect($s1->nomor_lengkap)->toBe('B-001/16740/VS.600/2026');
    expect($s2->fresh()->status)->toBe(SuratKeluar::STATUS_VOID);
    expect($s3->nomor_lengkap)->toBe('B-003/16740/VS.600/2026');
});

test('tes pergantian tahun mengembalikan urutan ke 001', function () {
    $service = app(PenomoranService::class);

    $s2026a = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Permohonan',
        'kode_arsip' => 'VS.330',
        'perihal' => 'Akhir tahun 2026',
        'tanggal_surat' => '2026-12-30',
    ], $this->user->id);

    $s2026b = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Permohonan',
        'kode_arsip' => 'VS.330',
        'perihal' => 'Akhir tahun 2026 #2',
        'tanggal_surat' => '2026-12-31',
    ], $this->user->id);

    $s2027 = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Permohonan',
        'kode_arsip' => 'VS.330',
        'perihal' => 'Awal tahun 2027',
        'tanggal_surat' => '2027-01-02',
    ], $this->user->id);

    expect($s2026a->nomor_lengkap)->toBe('B-001/16740/VS.330/2026');
    expect($s2026b->nomor_lengkap)->toBe('B-002/16740/VS.330/2026');
    expect($s2027->nomor_lengkap)->toBe('B-001/16740/VS.330/2027');
});

test('tes nomor urut surat masuk dan surat keluar tidak saling bertabrakan', function () {
    $service = app(PenomoranService::class);

    $sm1 = $service->catatSuratMasuk([
        'nomor_surat_pengirim' => '001/PROV/2026',
        'pengirim' => 'BPS Provinsi',
        'perihal' => 'Surat Masuk 1',
        'tanggal_diterima' => '2026-06-01',
    ], $this->user->id);

    $sk2 = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.600',
        'perihal' => 'Surat Keluar 2',
        'tanggal_surat' => '2026-06-01',
    ], $this->user->id);

    $sm3 = $service->catatSuratMasuk([
        'nomor_surat_pengirim' => '002/PROV/2026',
        'pengirim' => 'BPS Provinsi',
        'perihal' => 'Surat Masuk 3',
        'tanggal_diterima' => '2026-06-02',
    ], $this->user->id);

    expect($sm1->no_agenda)->toBe(1);
    expect($sk2->nomor_urut)->toBe(2);
    expect($sk2->nomor_lengkap)->toBe('B-002/16740/VS.600/2026');
    expect($sm3->no_agenda)->toBe(3);
});

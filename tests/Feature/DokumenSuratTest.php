<?php

use App\Models\User;
use App\Services\PenomoranService;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->seed(RoleAndUserSeeder::class);
    $this->seed(PengaturanSeeder::class);
});

test('cetak HTML/PDF dan unduh Word docx surat keluar menghasilkan dokumen lengkap', function () {
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $service = app(PenomoranService::class);

    $surat = $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.300',
        'tanggal_surat' => '2026-11-26',
        'alamat_tujuan' => 'WALIKOTA LUBUK LINGGAU',
        'tempat_tujuan' => 'di tempat',
        'perihal' => 'Undangan Rilis Berita Resmi Statistik 1 Desember 2026',
        'sifat' => 'Biasa',
        'lampiran' => '-',
        'isi_surat' => 'Dengan hormat, kami mengundang Bapak/Ibu untuk menghadiri Rilis BRS.',
        'penandatangan_jabatan' => 'Kepala,',
        'penandatangan_nama' => 'Uray Naviandi',
        'tembusan' => "Walikota Lubuk Linggau\nKepala BPS Provinsi Sumatera Selatan (sebagai laporan)",
    ], $pegawai->id);

    $this->actingAs($pegawai);

    $cetak = $this->get(route('surat-keluar.cetak', $surat));
    $cetak->assertOk();
    $cetak->assertSee('BADAN PUSAT STATISTIK');
    $cetak->assertSee($surat->nomor_lengkap);
    $cetak->assertSee('WALIKOTA LUBUK LINGGAU');
    $cetak->assertSee('Uray Naviandi');
    $cetak->assertSee('BerAKHLAK');

    $docx = $this->get(route('surat-keluar.docx', $surat));
    $docx->assertOk();
    $docx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    expect(substr($docx->baseResponse->getFile()->getContent(), 0, 2))->toBe('PK');

    $pdf = $this->get(route('surat-keluar.pdf', $surat));
    $pdf->assertOk();
    $pdf->assertHeader('content-type', 'application/pdf');
    expect(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');
});

test('pratinjau surat keluar yang belum disimpan tidak melempar UrlGenerationException', function () {
    $surat = new \App\Models\SuratKeluar([
        'jenis' => 'Surat Undangan',
        'nomor_lengkap' => 'B-001/16740/VS.300/2026',
        'tanggal_surat' => '2026-12-18',
        'sifat' => 'Biasa',
        'lampiran' => '-',
        'perihal' => 'Pratinjau Sebelum Terbit',
        'alamat_tujuan' => 'Camat Lubuklinggau Timur I',
        'tempat_tujuan' => 'di tempat',
        'isi_surat' => 'Isi surat pratinjau.',
        'penandatangan_jabatan' => 'Kepala,',
        'penandatangan_nama' => 'Uray Naviandi',
    ]);

    $html = view('surat-keluar.cetak', ['surat' => $surat, 'isPreview' => true])->render();

    expect($html)
        ->toContain('B-001/16740/VS.300/2026')
        ->toContain('Pratinjau Sebelum Terbit')
        ->toContain('sipada-pdf-viewport')
        ->not->toContain('sipadaPrint()')
        ->not->toContain('Unduh Word (.docx)');
});

test('cetak, pdf, dan word Nota Dinas menggunakan layout khusus Nota Dinas', function () {
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $service = app(PenomoranService::class);

    $nota = $service->terbitkanSuratKeluar([
        'jenis' => 'Nota Dinas',
        'kode_arsip' => 'HM.010',
        'tanggal_surat' => '2026-08-12',
        'alamat_tujuan' => 'Seluruh Pegawai BPS Kota Lubuk Linggau',
        'perihal' => 'Upacara Peringatan HUT ke-81 Kemerdekaan RI',
        'isi_surat' => 'Menindaklanjuti surat Plt. Sekretaris Utama BPS, bersama ini disampaikan pelaksanaan upacara.',
        'penandatangan_jabatan' => 'Kepala BPS Kota Lubuk Linggau',
        'penandatangan_nama' => 'Uray Naviandi, SST, M.Si.',
    ], $pegawai->id);

    $this->actingAs($pegawai);

    $cetak = $this->get(route('surat-keluar.cetak', $nota));
    $cetak->assertOk();
    $cetak->assertSee('NOTA DINAS');
    $cetak->assertSee('NOMOR ' . $nota->nomor_lengkap);
    $cetak->assertSee('Seluruh Pegawai BPS Kota Lubuk Linggau');
    $cetak->assertDontSee('BerAKHLAK');

    $docx = $this->get(route('surat-keluar.docx', $nota));
    $docx->assertOk();
    expect(substr($docx->baseResponse->getFile()->getContent(), 0, 2))->toBe('PK');

    $pdf = $this->get(route('surat-keluar.pdf', $nota));
    $pdf->assertOk();
    expect(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');
});

test('cetak, pdf, dan word SPD peserta menghasilkan dokumen Surat Perjalanan Dinas lengkap', function () {
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $service = app(PenomoranService::class);

    $st = $service->terbitkanSuratTugas([
        'jenis' => 'Perjadin Organik Luar Kota',
        'sumber_anggaran' => 'DIPA',
        'mak' => '054.01.GG.2902.BMA.006.530.A.524111',
        'kode_arsip' => 'KU.340',
        'tanggal_surat' => '2026-12-14',
        'tugas' => 'Perjalanan Dinas Konsultasi Teknis BPS Kota Lubuk Linggau ke Palembang',
        'tujuan' => 'Kota Palembang',
        'tempat_berangkat' => 'Kota Lubuk Linggau',
        'angkutan' => 'Kendaraan Umum',
        'tanggal_mulai' => '2026-12-14',
        'tanggal_selesai' => '2026-12-18',
    ], [
        [
            'tipe' => 'pegawai',
            'user_id' => $pegawai->id,
            'golongan' => 'III/b',
            'jabatan' => 'Statistisi Ahli Pertama',
        ],
    ], $pegawai->id);

    $peserta = $st->peserta()->firstOrFail();

    $this->actingAs($pegawai);

    $cetak = $this->get(route('spd.cetak', $peserta));
    $cetak->assertOk();
    $cetak->assertSee('SURAT PERJALANAN DINAS (SPD)');
    $cetak->assertSee($peserta->nomor_spd);
    $cetak->assertSee('Dian Apriyani, S.Si.');
    $cetak->assertSee('5 (Lima) hari');

    $docx = $this->get(route('spd.docx', $peserta));
    $docx->assertOk();
    expect(substr($docx->baseResponse->getFile()->getContent(), 0, 2))->toBe('PK');

    $pdf = $this->get(route('spd.pdf', $peserta));
    $pdf->assertOk();
    expect(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');

    $stCetak = $this->get(route('surat-tugas.cetak', $st));
    $stCetak->assertOk();
    $stCetak->assertSee('SURAT TUGAS');
    $stCetak->assertSee($st->suratKeluar->nomor_lengkap);
    $stCetak->assertSee('Memberi Tugas');
    $stCetak->assertSee('Uray Naviandi');

    $stDocx = $this->get(route('surat-tugas.docx', $st));
    $stDocx->assertOk();
    expect(substr($stDocx->baseResponse->getFile()->getContent(), 0, 2))->toBe('PK');

    $stPdf = $this->get(route('surat-tugas.pdf', $st));
    $stPdf->assertOk();
    expect(substr((string) $stPdf->getContent(), 0, 4))->toBe('%PDF');
});

test('memilih pegawai di form Surat Tugas otomatis mengisi nama_mitra, nip, dan jabatan', function () {
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $this->actingAs($pegawai);

    $component = \Livewire\Livewire::test(\App\Filament\Resources\SuratTugasResource\Pages\CreateSuratTugas::class);
    $peserta = $component->get('data.peserta_list');
    $uuid = array_key_first($peserta);

    $component->set("data.peserta_list.{$uuid}.user_id", $pegawai->id);

    expect($component->get("data.peserta_list.{$uuid}.nama_mitra"))->toBe($pegawai->name)
        ->and($component->get("data.peserta_list.{$uuid}.nip"))->toBe($pegawai->nip)
        ->and($component->get("data.peserta_list.{$uuid}.jabatan"))->toBe($pegawai->jabatan);
});

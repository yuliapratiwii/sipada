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
        ->toContain('sipadaClosePreview()')
        ->not->toContain('sipadaPrint()')
        ->not->toContain('Unduh Word (.docx)');
});

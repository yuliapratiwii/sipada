<?php

use App\Exports\DaftarSuratExport;
use App\Exports\SuratTugasExport;
use App\Models\User;
use App\Services\PenomoranService;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Artisan;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->seed(RoleAndUserSeeder::class);
    $this->seed(PengaturanSeeder::class);
});

test('halaman login dan panel Filament dapat diakses sesuai peran', function () {
    $this->get('/admin/login')->assertOk();

    $admin = User::where('email', 'admin@bps16740.go.id')->first();
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $kepala = User::where('email', 'kepala@bps16740.go.id')->first();

    // Admin TU akses penuh ke master data & pengaturan
    $this->actingAs($admin);
    $this->get('/admin')->assertOk();
    $this->get('/admin/register-surats')->assertOk();
    $this->get('/admin/surat-keluars')->assertOk();
    $this->get('/admin/surat-masuks')->assertOk();
    $this->get('/admin/surat-tugas')->assertOk();
    $this->get('/admin/kode-arsips')->assertOk();
    $this->get('/admin/users')->assertOk();
    $this->get('/admin/pengaturan-page')->assertOk();

    // Pegawai bisa ambil nomor, catat surat masuk, buat surat tugas, kelola kode arsip, tapi ditolak di pengaturan & user
    \Illuminate\Support\Facades\Auth::logout();
    $this->flushSession();
    $this->actingAs($pegawai);
    $this->get('/admin/profile')->assertOk();
    $this->get('/admin/surat-keluars/ambil-nomor')->assertOk();
    $this->get('/admin/surat-masuks/catat')->assertOk();
    $this->get('/admin/surat-tugas/buat')->assertOk();
    $this->get('/admin/kode-arsips')->assertOk();
    $this->get('/admin/pengaturan-page')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();

    // Kepala bisa lihat register, ditolak create
    \Illuminate\Support\Facades\Auth::logout();
    $this->flushSession();
    $this->actingAs($kepala);
    $this->get('/admin/register-surats')->assertOk();
    $this->get('/admin/surat-keluars/ambil-nomor')->assertForbidden();
    $this->get('/admin/surat-masuks/catat')->assertForbidden();
});

test('ekspor Excel DaftarSuratExport menghasilkan file xlsx dengan kolom Daftar Surat 2026', function () {
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $admin = User::where('email', 'admin@bps16740.go.id')->first();
    $service = app(PenomoranService::class);

    $service->terbitkanSuratKeluar([
        'jenis' => 'Surat Undangan',
        'kode_arsip' => 'VS.600',
        'alamat_tujuan' => 'Dinas Kominfo',
        'perihal' => 'Undangan Rilis BRS',
        'tanggal_surat' => '2026-06-01',
    ], $pegawai->id);

    $service->catatSuratMasuk([
        'nomor_surat_pengirim' => '005/PROV/2026',
        'pengirim' => 'BPS Provinsi Sumsel',
        'perihal' => 'Koordinasi Sakernas',
        'tanggal_diterima' => '2026-06-02',
    ], $admin->id);

    $raw = Excel::raw(new DaftarSuratExport(), \Maatwebsite\Excel\Excel::XLSX);
    $tmp = tempnam(sys_get_temp_dir(), 'sipada_exp_') . '.xlsx';
    file_put_contents($tmp, $raw);

    $ss = IOFactory::load($tmp);
    $rows = $ss->getActiveSheet()->toArray(null, false, false, true);
    @unlink($tmp);

    expect($rows[1]['A'])->toBe('No.');
    expect($rows[1]['B'])->toBe('Surat Masuk');
    expect($rows[1]['G'])->toBe('Surat Keluar');
    expect($rows[2]['B'])->toBe('Nomor Tanggal Surat');
    expect($rows[2]['I'])->toBe('Isi Surat');
    expect($rows[2]['L'])->toBe('Kode Arsip');
    expect($rows[2]['M'])->toBe('Kode Pengesahan');

    // Minimal 2 baris data (row 3 & 4)
    expect(count($rows))->toBeGreaterThanOrEqual(4);

    // Uji ekspor SuratTugasExport (XLSX & CSV)
    $stRaw = Excel::raw(new SuratTugasExport(null, 2026), \Maatwebsite\Excel\Excel::XLSX);
    expect(strlen($stRaw))->toBeGreaterThan(100);
});

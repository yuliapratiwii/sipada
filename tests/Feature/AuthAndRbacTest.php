<?php

use App\Models\KodeArsip;
use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    Artisan::call('migrate:fresh');
    $this->seed(RoleAndUserSeeder::class);
});

test('pengguna dapat login menggunakan email maupun NIP jika aktif', function () {
    $okEmail = Auth::attempt(['email' => 'pegawai@bps16740.go.id', 'password' => 'password', 'aktif' => true]);
    expect($okEmail)->toBeTrue();
    Auth::logout();

    $okNip = Auth::attempt(['nip' => '199807052022012001', 'password' => 'password', 'aktif' => true]);
    expect($okNip)->toBeTrue();
    Auth::logout();

    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $pegawai->update(['aktif' => false]);

    $blocked = Auth::attempt(['nip' => '199807052022012001', 'password' => 'password', 'aktif' => true]);
    expect($blocked)->toBeFalse();
});

test('hak akses peran ADMIN_TU, PEGAWAI, dan KEPALA sesuai kebijakan', function () {
    $admin = User::where('email', 'admin@bps16740.go.id')->first();
    $pegawai = User::where('email', 'pegawai@bps16740.go.id')->first();
    $kepala = User::where('email', 'kepala@bps16740.go.id')->first();

    $suratKeluar = new SuratKeluar(['status' => SuratKeluar::STATUS_MENUNGGU_TTD]);
    $suratMasuk = new SuratMasuk(['status' => SuratMasuk::STATUS_BARU]);

    // ADMIN_TU: catat surat masuk, void nomor, kelola kode arsip, pegawai, pengaturan
    expect($admin->can('create', SuratMasuk::class))->toBeTrue();
    expect($admin->can('void', $suratKeluar))->toBeTrue();
    expect($admin->can('create', KodeArsip::class))->toBeTrue();
    expect($admin->can('create', User::class))->toBeTrue();
    expect($admin->can('viewAny', Pengaturan::class))->toBeTrue();
    expect($admin->can('sign', $suratKeluar))->toBeFalse();
    expect($admin->can('delete', $suratKeluar))->toBeFalse();

    // PEGAWAI: CRUD surat masuk, surat keluar (termasuk void), surat tugas, kode arsip; tidak bisa kelola user/pengaturan/TTD
    expect($pegawai->can('create', SuratKeluar::class))->toBeTrue();
    expect($pegawai->can('create', SuratTugas::class))->toBeTrue();
    expect($pegawai->can('create', SuratMasuk::class))->toBeTrue();
    expect($pegawai->can('create', KodeArsip::class))->toBeTrue();
    expect($pegawai->can('void', $suratKeluar))->toBeTrue();
    expect($pegawai->can('sign', $suratKeluar))->toBeFalse();
    expect($pegawai->can('create', User::class))->toBeFalse();

    // KEPALA: tanda tangan surat keluar & disposisi surat masuk
    expect($kepala->can('sign', $suratKeluar))->toBeTrue();
    expect($kepala->can('disposisi', $suratMasuk))->toBeTrue();
    expect($kepala->can('void', $suratKeluar))->toBeFalse();
    expect($kepala->can('create', User::class))->toBeFalse();
});

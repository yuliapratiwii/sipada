<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_arsip', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->text('uraian');
            $table->string('kategori', 100)->nullable()->index();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 60)->unique();
            $table->text('nilai')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('urutan_nomor', function (Blueprint $table) {
            $table->string('jenis_urutan', 40);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();

            $table->primary(['jenis_urutan', 'tahun']);
        });

        Schema::create('surat_keluar', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 60)->index();
            $table->string('jenis_urutan', 40)->default('SURAT_KELUAR')->index();
            $table->unsignedSmallInteger('tahun')->index();
            $table->unsignedInteger('nomor_urut');
            $table->string('nomor_lengkap', 120)->unique();
            $table->date('tanggal_surat')->index();
            $table->text('alamat_tujuan')->nullable();
            $table->text('perihal');
            $table->string('kode_arsip', 30)->nullable()->index();
            $table->string('tanggal_kegiatan', 150)->nullable();
            $table->foreignId('penyusun_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('penyusun_nama', 120)->nullable();
            $table->string('status', 30)->default('DRAF_NOMOR')->index();
            $table->text('alasan_void')->nullable();
            $table->foreignId('void_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('void_at')->nullable();
            $table->foreignId('ditandatangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditandatangani_at')->nullable();
            $table->string('file_scan', 255)->nullable();
            $table->timestamps();

            $table->index(['tahun', 'jenis_urutan', 'nomor_urut']);
        });

        Schema::create('surat_masuk', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            $table->unsignedInteger('no_agenda');
            $table->string('nomor_surat_pengirim', 150)->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->date('tanggal_diterima')->nullable()->index();
            $table->string('nama_penerima', 120)->nullable();
            $table->string('pengirim', 255)->nullable();
            $table->string('kategori', 80)->default('Lainnya')->index();
            $table->text('perihal');
            $table->string('kode_arsip', 30)->nullable()->index();
            $table->string('file_scan', 255)->nullable();
            $table->string('status', 30)->default('BARU')->index();
            $table->foreignId('pencatat_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'no_agenda']);
        });

        Schema::create('disposisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuk')->cascadeOnDelete();
            $table->foreignId('dari_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kepada_id')->constrained('users')->cascadeOnDelete();
            $table->text('instruksi');
            $table->date('batas_waktu')->nullable();
            $table->string('status', 30)->default('BARU')->index();
            $table->text('catatan_tindak_lanjut')->nullable();
            $table->timestamps();
        });

        Schema::create('surat_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_keluar_id')->constrained('surat_keluar')->cascadeOnDelete();
            $table->string('jenis', 60)->index();
            $table->string('sumber_anggaran', 30)->default('DIPA');
            $table->string('mak', 120)->nullable();
            $table->text('menimbang')->nullable();
            $table->text('tugas');
            $table->text('tujuan')->nullable();
            $table->string('tempat_berangkat', 150)->default('BPS Kota Lubuklinggau');
            $table->string('tempat_kembali', 150)->default('BPS Kota Lubuklinggau');
            $table->string('angkutan', 80)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('lembar_visum', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('surat_tugas_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_tugas_id')->constrained('surat_tugas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_mitra', 150)->nullable();
            $table->string('nip', 40)->nullable();
            $table->string('golongan', 30)->nullable();
            $table->string('jabatan', 120)->nullable();
            $table->string('nomor_spd', 120)->nullable()->unique();
            $table->unsignedInteger('nomor_urut_spd')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 60)->index();
            $table->string('entitas', 60)->index();
            $table->unsignedBigInteger('entitas_id')->nullable()->index();
            $table->json('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('surat_tugas_peserta');
        Schema::dropIfExists('surat_tugas');
        Schema::dropIfExists('disposisi');
        Schema::dropIfExists('surat_masuk');
        Schema::dropIfExists('surat_keluar');
        Schema::dropIfExists('urutan_nomor');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('kode_arsip');
    }
};

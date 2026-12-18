<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->string('sifat', 40)->default('Biasa')->after('perihal');
            $table->string('lampiran', 100)->default('-')->after('sifat');
            $table->string('tempat_tujuan', 120)->default('di tempat')->after('alamat_tujuan');
            $table->text('isi_surat')->nullable()->after('lampiran');
            $table->string('penandatangan_jabatan', 120)->nullable()->after('isi_surat');
            $table->string('penandatangan_nama', 150)->nullable()->after('penandatangan_jabatan');
            $table->text('tembusan')->nullable()->after('penandatangan_nama');
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->dropColumn([
                'sifat',
                'lampiran',
                'tempat_tujuan',
                'isi_surat',
                'penandatangan_jabatan',
                'penandatangan_nama',
                'tembusan',
            ]);
        });
    }
};

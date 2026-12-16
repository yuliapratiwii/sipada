<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP VIEW IF EXISTS register_surat_view');
            DB::statement("
                CREATE VIEW register_surat_view AS
                SELECT
                    ('MASUK-' || sm.id)::varchar(120) AS uid,
                    sm.id AS sumber_id,
                    'MASUK'::varchar(20) AS arah,
                    sm.tahun AS tahun,
                    sm.no_agenda AS nomor_urut,
                    sm.no_agenda::varchar(120) AS nomor_utama,
                    sm.nomor_surat_pengirim::varchar(150) AS nomor_pengirim,
                    COALESCE(sm.tanggal_diterima, sm.tanggal_surat) AS tanggal_surat,
                    sm.kategori::varchar(80) AS jenis,
                    sm.perihal AS perihal,
                    sm.pengirim::varchar(255) AS pihak_terkait,
                    sm.kode_arsip::varchar(30) AS kode_arsip,
                    sm.pencatat_id AS user_id,
                    COALESCE(u.name, sm.nama_penerima)::varchar(255) AS penyusun_nama,
                    sm.status::varchar(30) AS status,
                    sm.file_scan::varchar(255) AS file_scan,
                    sm.created_at AS created_at
                FROM surat_masuk sm
                LEFT JOIN users u ON u.id = sm.pencatat_id

                UNION ALL

                SELECT
                    ('KELUAR-' || sk.id)::varchar(120) AS uid,
                    sk.id AS sumber_id,
                    'KELUAR'::varchar(20) AS arah,
                    sk.tahun AS tahun,
                    sk.nomor_urut AS nomor_urut,
                    sk.nomor_lengkap::varchar(120) AS nomor_utama,
                    NULL::varchar(150) AS nomor_pengirim,
                    sk.tanggal_surat AS tanggal_surat,
                    sk.jenis::varchar(80) AS jenis,
                    sk.perihal AS perihal,
                    sk.alamat_tujuan AS pihak_terkait,
                    sk.kode_arsip::varchar(30) AS kode_arsip,
                    sk.penyusun_id AS user_id,
                    COALESCE(sk.penyusun_nama, u2.name)::varchar(255) AS penyusun_nama,
                    sk.status::varchar(30) AS status,
                    sk.file_scan::varchar(255) AS file_scan,
                    sk.created_at AS created_at
                FROM surat_keluar sk
                LEFT JOIN users u2 ON u2.id = sk.penyusun_id
            ");

            return;
        }

        DB::statement("
            CREATE OR REPLACE VIEW register_surat_view AS
            SELECT
                CONVERT(CONCAT('MASUK-', sm.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS uid,
                sm.id AS sumber_id,
                CONVERT('MASUK' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS arah,
                sm.tahun AS tahun,
                sm.no_agenda AS nomor_urut,
                CONVERT(CAST(sm.no_agenda AS CHAR(120)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nomor_utama,
                sm.nomor_surat_pengirim COLLATE utf8mb4_unicode_ci AS nomor_pengirim,
                COALESCE(sm.tanggal_diterima, sm.tanggal_surat) AS tanggal_surat,
                sm.kategori COLLATE utf8mb4_unicode_ci AS jenis,
                sm.perihal COLLATE utf8mb4_unicode_ci AS perihal,
                sm.pengirim COLLATE utf8mb4_unicode_ci AS pihak_terkait,
                sm.kode_arsip COLLATE utf8mb4_unicode_ci AS kode_arsip,
                sm.pencatat_id AS user_id,
                COALESCE(u.name, sm.nama_penerima) COLLATE utf8mb4_unicode_ci AS penyusun_nama,
                sm.status COLLATE utf8mb4_unicode_ci AS status,
                sm.file_scan COLLATE utf8mb4_unicode_ci AS file_scan,
                sm.created_at AS created_at
            FROM surat_masuk sm
            LEFT JOIN users u ON u.id = sm.pencatat_id

            UNION ALL

            SELECT
                CONVERT(CONCAT('KELUAR-', sk.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS uid,
                sk.id AS sumber_id,
                CONVERT('KELUAR' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS arah,
                sk.tahun AS tahun,
                sk.nomor_urut AS nomor_urut,
                sk.nomor_lengkap COLLATE utf8mb4_unicode_ci AS nomor_utama,
                CAST(NULL AS CHAR(150)) COLLATE utf8mb4_unicode_ci AS nomor_pengirim,
                sk.tanggal_surat AS tanggal_surat,
                sk.jenis COLLATE utf8mb4_unicode_ci AS jenis,
                sk.perihal COLLATE utf8mb4_unicode_ci AS perihal,
                sk.alamat_tujuan COLLATE utf8mb4_unicode_ci AS pihak_terkait,
                sk.kode_arsip COLLATE utf8mb4_unicode_ci AS kode_arsip,
                sk.penyusun_id AS user_id,
                COALESCE(sk.penyusun_nama, u2.name) COLLATE utf8mb4_unicode_ci AS penyusun_nama,
                sk.status COLLATE utf8mb4_unicode_ci AS status,
                sk.file_scan COLLATE utf8mb4_unicode_ci AS file_scan,
                sk.created_at AS created_at
            FROM surat_keluar sk
            LEFT JOIN users u2 ON u2.id = sk.penyusun_id
        ");
    }

    public function down(): void
    {
        // Biarkan view tetap kompatibel saat rollback parsial
    }
};

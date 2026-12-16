<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Disposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\PenomoranService;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@bps16740.go.id')->first();
        $pegawai = User::query()->where('email', 'pegawai@bps16740.go.id')->first();
        $kepala = User::query()->where('email', 'kepala@bps16740.go.id')->first();

        if (! $admin || ! $pegawai || ! $kepala) {
            return;
        }

        $service = app(PenomoranService::class);

        // Sampel Surat Masuk bulan Desember 2026
        $sm1 = $service->catatSuratMasuk([
            'nomor_surat_pengirim' => '005/16000/VS.600/2026',
            'tanggal_surat' => '2026-12-10',
            'tanggal_diterima' => '2026-12-11',
            'nama_penerima' => 'Admin Tata Usaha',
            'pengirim' => 'BPS Provinsi Sumatera Selatan',
            'kategori' => 'Surat dari BPS Provinsi',
            'perihal' => 'Undangan Rapat Evaluasi Kegiatan Statistik Tahun 2026 dan Persiapan Sensus Ekonomi',
            'kode_arsip' => 'VS.600',
        ], $admin->id, '127.0.0.1');

        Disposisi::query()->create([
            'surat_masuk_id' => $sm1->id,
            'dari_id' => $kepala->id,
            'kepada_id' => $pegawai->id,
            'instruksi' => 'Siapkan bahan paparan capaian kegiatan Susenas & Sakernas 2026.',
            'batas_waktu' => '2026-12-16',
            'status' => 'BARU',
        ]);
        $sm1->update(['status' => SuratMasuk::STATUS_DIDISPOSISI]);
        AuditLog::record('DISPOSISI_SURAT_MASUK', 'surat_masuk', $sm1->id, ['kepada_id' => $pegawai->id], $kepala->id, '127.0.0.1');

        $service->catatSuratMasuk([
            'nomor_surat_pengirim' => '800/412/DISKOMINFO/2026',
            'tanggal_surat' => '2026-12-12',
            'tanggal_diterima' => '2026-12-14',
            'nama_penerima' => 'Admin Tata Usaha',
            'pengirim' => 'Dinas Komunikasi dan Informatika Kota Lubuklinggau',
            'kategori' => 'Permohonan Data',
            'perihal' => 'Permohonan Data Inflasi, PDRB, dan Indikator Kesejahteraan Rakyat Tahun 2025-2026',
            'kode_arsip' => 'VS.330',
        ], $admin->id, '127.0.0.1');

        // Sampel Surat Keluar bulan Desember 2026 (melanjutkan urutan B-572, B-573, B-574)
        $sk1 = $service->terbitkanSuratKeluar([
            'jenis' => 'Surat Undangan',
            'kode_arsip' => 'VS.600',
            'tanggal_surat' => '2026-12-12',
            'alamat_tujuan' => 'OPD dan Media Massa Kota Lubuklinggau',
            'perihal' => 'Undangan Rilis Berita Resmi Statistik (BRS) Desember 2026',
            'tanggal_kegiatan' => '2026-12-18',
            'status' => SuratKeluar::STATUS_TERKIRIM,
        ], $pegawai->id, '127.0.0.1');

        $sk2 = $service->terbitkanSuratKeluar([
            'jenis' => 'Surat Permohonan',
            'kode_arsip' => 'PR.110',
            'tanggal_surat' => '2026-12-14',
            'alamat_tujuan' => 'Sekretariat Daerah Kota Lubuklinggau',
            'perihal' => 'Permohonan Narasumber Sosialisasi Satu Data Indonesia Tingkat Kota Lubuklinggau',
            'status' => SuratKeluar::STATUS_DRAF_NOMOR,
        ], $pegawai->id, '127.0.0.1');

        $skVoid = $service->terbitkanSuratKeluar([
            'jenis' => 'Surat Peminjaman',
            'kode_arsip' => 'PL.520',
            'tanggal_surat' => '2026-12-15',
            'alamat_tujuan' => 'Bagian Umum Pemkot Lubuklinggau',
            'perihal' => 'Peminjaman Aula Rapat (Batal karena jadwal dipindah ke kantor BPS)',
        ], $pegawai->id, '127.0.0.1');

        $service->voidSuratKeluar($skVoid, 'Kegiatan dipindahkan ke Aula BPS Kota Lubuklinggau', $admin->id, '127.0.0.1');

        // Sampel Nota Dinas
        $service->terbitkanSuratKeluar([
            'jenis' => 'Nota Dinas',
            'kode_arsip' => 'KP.300',
            'tanggal_surat' => '2026-12-15',
            'alamat_tujuan' => 'Seluruh Pegawai BPS Kota Lubuklinggau',
            'perihal' => 'Jadwal Rapat Evaluasi Kinerja Akhir Tahun 2026',
            'status' => SuratKeluar::STATUS_TERKIRIM,
        ], $pegawai->id, '127.0.0.1');
    }
}

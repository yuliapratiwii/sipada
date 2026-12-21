<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $peserta->nomor_spd ?: 'SPD' }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 16mm;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .hdr-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .hdr-table td { vertical-align: top; }
        .spd-title { text-align: center; font-weight: bold; text-decoration: underline; font-size: 10.5pt; margin: 8px 0 12px; }
        table.spd-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.spd-table td { border: 1px solid #000000; padding: 4px 6px; vertical-align: top; }
        .col-no { width: 24px; text-align: center; }
        .col-label { width: 38%; }
        table.sub-pengikut { width: 100%; border-collapse: collapse; margin: -4px -6px; }
        table.sub-pengikut td { border: 1px solid #000000; padding: 3px 6px; }
        .ttd-wrap { width: 250px; margin-left: auto; margin-bottom: 12px; page-break-inside: avoid; }
        .ttd-center { text-align: center; margin-top: 8px; }
        .ttd-space { height: 50px; }
        .tembusan { font-size: 8.5pt; }
    </style>
</head>
<body>
    <table class="hdr-table">
        <tr>
            <td style="width: 60%;">
                BADAN PUSAT STATISTIK<br>
                KOTA LUBUK LINGGAU
            </td>
            <td style="width: 40%;">
                <table style="border-collapse: collapse;">
                    <tr><td style="padding-right: 8px;">Nomor</td><td>: {{ $peserta->nomor_spd ?: '-' }}</td></tr>
                    <tr><td style="padding-right: 8px;">Lembar</td><td>:</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="spd-title">SURAT PERJALANAN DINAS (SPD)</div>

    <table class="spd-table">
        <tr>
            <td class="col-no">1.</td>
            <td class="col-label">Pejabat Pembuat Komitmen</td>
            <td>{{ $ppkNama }}</td>
        </tr>
        <tr>
            <td class="col-no">2.</td>
            <td class="col-label">Nama pegawai yang melaksanakan perjalanan dinas</td>
            <td>{{ $peserta->nama_lengkap }}</td>
        </tr>
        <tr>
            <td class="col-no">3.</td>
            <td class="col-label">
                a. Pangkat dan golongan<br>
                b. Jabatan / Instansi<br>
                c. Tingkat Biaya Perjalanan Dinas
            </td>
            <td>
                {{ $peserta->golongan ?: '-' }}<br>
                {{ ($peserta->jabatan ?: '-') . ' / BPS Kota Lubuk Linggau' }}<br>
                C
            </td>
        </tr>
        <tr>
            <td class="col-no">4.</td>
            <td class="col-label">Maksud perjalanan dinas</td>
            <td>{{ $st?->tugas ?: '-' }}</td>
        </tr>
        <tr>
            <td class="col-no">5.</td>
            <td class="col-label">Alat Angkutan yang dipergunakan</td>
            <td>{{ $st?->angkutan ?: 'Kendaraan Umum' }}</td>
        </tr>
        <tr>
            <td class="col-no">6.</td>
            <td class="col-label">
                a. Tempat keberangkatan<br>
                b. Tempat tujuan
            </td>
            <td>
                {{ $st?->tempat_berangkat ?: 'Kota Lubuk Linggau' }}<br>
                {{ $st?->tujuan ?: '-' }}
            </td>
        </tr>
        <tr>
            <td class="col-no">7.</td>
            <td class="col-label">
                a. Lamanya perjalanan dinas<br>
                b. Tanggal berangkat<br>
                c. Tanggal harus kembali/tiba ditempat baru *)
            </td>
            <td>
                {{ $lamaHari }} ({{ $lamaTerbilang }}) hari<br>
                {{ $tglMulai }}<br>
                {{ $tglSelesai }}
            </td>
        </tr>
        <tr>
            <td class="col-no">8.</td>
            <td class="col-label">Pengikut</td>
            <td style="padding: 0;">
                <table class="sub-pengikut">
                    <tr>
                        <td style="width: 35%; border-top: none; border-left: none;">Umur</td>
                        <td style="width: 65%; border-top: none; border-right: none;">Hubungan keluarga/keterangan</td>
                    </tr>
                    <tr>
                        <td style="height: 18px; border-bottom: none; border-left: none;">&nbsp;</td>
                        <td style="height: 18px; border-bottom: none; border-right: none;">&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="col-no">9.</td>
            <td class="col-label">
                Pembebanan Anggaran<br>
                &nbsp;&nbsp;&nbsp;&nbsp;Program<br>
                &nbsp;&nbsp;&nbsp;&nbsp;Aktivitas<br>
                &nbsp;&nbsp;&nbsp;&nbsp;KRO RO<br>
                &nbsp;&nbsp;&nbsp;&nbsp;Komponen<br>
                &nbsp;&nbsp;&nbsp;&nbsp;Sub Komponen<br>
                a. Instansi<br>
                b. Mata Anggaran
            </td>
            <td>
                <br>
                {{ $programCode }}<br>
                {{ $aktivitasCode }}<br>
                {{ $kroCode }} / {{ $roCode }}<br>
                {{ $komponenCode }}<br>
                {{ $subKomponenCode }}<br>
                Badan Pusat Statistik Kota Lubuk Linggau<br>
                {{ $akunCode }}
            </td>
        </tr>
        <tr>
            <td class="col-no">10.</td>
            <td class="col-label">Keterangan lain-lain</td>
            <td></td>
        </tr>
    </table>

    <div class="ttd-wrap">
        <table style="border-collapse: collapse;">
            <tr><td style="padding-right: 6px;">Dikeluarkan di</td><td>: Lubuk Linggau</td></tr>
            <tr><td style="padding-right: 6px;">Pada tanggal</td><td>: {{ $tglSurat }}</td></tr>
        </table>
        <div class="ttd-center">
            <div>Pejabat Pembuat Komitmen</div>
            <div>Badan Pusat Statistik</div>
            <div>Kota Lubuk Linggau</div>
            <div class="ttd-space"></div>
            <div style="text-decoration: underline;">{{ $ppkNama }}</div>
            <div>NIP. {{ $ppkNip }}</div>
        </div>
    </div>

    <div class="tembusan">
        <div>Tembusan disampaikan kepada:</div>
        <div>1.</div>
        <div>2.</div>
    </div>
</body>
</html>

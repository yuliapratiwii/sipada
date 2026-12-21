<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $surat->nomor_lengkap }}</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 20mm 22mm 20mm;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        .pdf-footer {
            position: fixed;
            bottom: -14mm;
            left: 0;
            right: 0;
            text-align: left;
        }
        .pdf-footer img {
            height: 34px;
            width: auto;
            margin-right: 14px;
            vertical-align: middle;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #000000;
            margin-bottom: 14px;
        }
        .kop-table td {
            padding-bottom: 8px;
            vertical-align: middle;
        }
        .kop-logo {
            width: 78px;
        }
        .kop-logo img {
            width: 66px;
            height: auto;
        }
        .kop-text {
            font-family: Arial, Helvetica, sans-serif;
        }
        .kop-title {
            font-size: 13.5pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.2;
        }
        .kop-sub {
            font-size: 8.5pt;
            line-height: 1.35;
            margin-top: 2px;
        }
        .meta-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-wrap td {
            vertical-align: top;
        }
        .meta-table {
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1.5px 4px 1.5px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 74px;
        }
        .meta-colon {
            width: 10px;
        }
        .tgl-kanan {
            text-align: right;
            white-space: nowrap;
        }
        .tujuan {
            margin-bottom: 14px;
        }
        .isi {
            text-align: justify;
            margin-bottom: 12px;
        }
        .wbk {
            text-align: justify;
            margin-bottom: 10px;
        }
        .penutup {
            margin-bottom: 22px;
        }
        .ttd-table {
            width: 250px;
            margin-left: auto;
            border-collapse: collapse;
            margin-bottom: 18px;
            page-break-inside: avoid;
            text-align: center;
        }
        .ttd-table td {
            text-align: center;
        }
        .ttd-space {
            height: 82px;
        }
        .tembusan {
            font-size: 10pt;
            page-break-inside: avoid;
        }
        .tembusan ol {
            margin: 4px 0 0 18px;
            padding: 0;
        }
    </style>
</head>
<body style="{{ ($surat->jenis === 'Nota Dinas') ? 'font-family: Arial, Helvetica, sans-serif;' : '' }}">
    @php
        $tgl = $surat->tanggal_surat
            ? \Carbon\Carbon::parse($surat->tanggal_surat)->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');
        $isi = trim((string) ($surat->isi_surat ?: \App\Models\SuratKeluar::defaultIsiUntukJenis($surat->jenis ?? 'Surat Undangan')));
        $tembusanList = array_values(array_filter(
            array_map('trim', preg_split('/\r?\n/', (string) ($surat->tembusan ?? ''))),
            fn ($l) => $l !== ''
        ));
    @endphp

    @if ($surat->jenis === 'Nota Dinas')
        <div style="text-align: center; font-size: 13pt; line-height: 1.35; margin-bottom: 18px;">
            <div>BADAN PUSAT STATISTIK</div>
            <div>KOTA LUBUK LINGGAU</div>
        </div>
        <div style="text-align: center; font-size: 11.5pt; line-height: 1.4; margin-bottom: 20px;">
            <div>NOTA DINAS</div>
            <div>NOMOR {{ $surat->nomor_lengkap }}</div>
        </div>

        <table class="meta-table" style="margin-bottom: 20px;">
            <tr>
                <td class="meta-label">Yth.</td>
                <td class="meta-colon">:</td>
                <td>{{ $surat->alamat_tujuan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Dari</td>
                <td class="meta-colon">:</td>
                <td>{{ $surat->penandatangan_jabatan ?: 'Kepala BPS Kota Lubuk Linggau' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Hal</td>
                <td class="meta-colon">:</td>
                <td>{{ $surat->perihal }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal</td>
                <td class="meta-colon">:</td>
                <td>{{ $tgl }}</td>
            </tr>
        </table>

        <div class="isi" style="margin-bottom: 24px;">{!! nl2br(e($isi)) !!}</div>

        <table class="ttd-table">
            <tr>
                <td class="ttd-space"></td>
            </tr>
            <tr>
                <td>{{ $surat->penandatangan_nama ?: 'Uray Naviandi, SST, M.Si.' }}</td>
            </tr>
        </table>
    @else
    @if (file_exists(public_path('images/logo-berakhlak.png')) || file_exists(public_path('images/logo-bangga.png')))
        <div class="pdf-footer">
            @if (file_exists(public_path('images/logo-berakhlak.png')))
                <img src="{{ public_path('images/logo-berakhlak.png') }}" alt="BerAKHLAK">
            @endif
            @if (file_exists(public_path('images/logo-bangga.png')))
                <img src="{{ public_path('images/logo-bangga.png') }}" alt="Bangga Melayani Bangsa">
            @endif
        </div>
    @endif

    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if (file_exists(public_path('images/logo-bps.png')))
                    <img src="{{ public_path('images/logo-bps.png') }}" alt="Logo BPS">
                @endif
            </td>
            <td class="kop-text">
                <div class="kop-title">BADAN PUSAT STATISTIK</div>
                <div class="kop-title">KOTA LUBUK LINGGAU</div>
                <div class="kop-sub">
                    Jalan Perumdam No.01 Kelurahan Lubuk Tanjung, Kota Lubuk Linggau 31614<br>
                    Telp dan Fax: (0733) 323693<br>
                    Homepage: http://www.lubuklinggaukota.bps.go.id &nbsp; E-mail: bps1674@bps.go.id
                </div>
            </td>
        </tr>
    </table>

    <table class="meta-wrap">
        <tr>
            <td>
                <table class="meta-table">
                    <tr>
                        <td class="meta-label">Nomor</td>
                        <td class="meta-colon">:</td>
                        <td>{{ $surat->nomor_lengkap }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Sifat</td>
                        <td class="meta-colon">:</td>
                        <td>{{ $surat->sifat ?: 'Biasa' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Lampiran</td>
                        <td class="meta-colon">:</td>
                        <td>{{ $surat->lampiran ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Hal</td>
                        <td class="meta-colon">:</td>
                        <td><strong>{{ $surat->perihal }}</strong></td>
                    </tr>
                </table>
            </td>
            <td class="tgl-kanan">Lubuk Linggau, {{ $tgl }}</td>
        </tr>
    </table>

    <div class="tujuan">
        <strong>Yth. {{ $surat->alamat_tujuan ?: '-' }}</strong><br>
        <span style="padding-left: 28px;">{{ $surat->tempat_tujuan ?: 'di tempat' }}</span>
    </div>

    <div class="isi">{!! nl2br(e($isi)) !!}</div>

    <div class="wbk">
        Dalam rangka mendukung WBK dan WBBM, BPS Kota Lubuk Linggau berkomitmen menjaga integritas dan memegang teguh nilai-nilai ASN BerAKHLAK. Apabila dalam pelayanan kami terdapat penyimpangan/pelanggaran kode etik, mohon berkenan melaporkan melalui lapor.go.id atau WA : 0822-7877-9667.
    </div>

    <div class="penutup">
        Demikian disampaikan, atas perhatian dan kerjasamanya disampaikan terima kasih.
    </div>

    <table class="ttd-table">
        <tr>
            <td>{{ $surat->penandatangan_jabatan ?: 'Kepala BPS Kota Lubuk Linggau' }}</td>
        </tr>
        <tr>
            <td class="ttd-space"></td>
        </tr>
        <tr>
            <td><strong>{{ $surat->penandatangan_nama ?: 'Uray Naviandi' }}</strong></td>
        </tr>
    </table>

    @if (! empty($tembusanList))
        <div class="tembusan">
            <strong>Tembusan Yth.</strong>
            <ol>
                @foreach ($tembusanList as $t)
                    <li>{{ preg_replace('/^\d+\.\s*/', '', $t) }}</li>
                @endforeach
            </ol>
        </div>
    @endif
    @endif
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $surat->nomor_lengkap }} — Cetak Surat</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 20mm 16mm 20mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background: #F1F5F9;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #0B4F8A;
            color: #FFFFFF;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .btn-white {
            background: #FFFFFF;
            color: #0B4F8A;
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.14);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.35);
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #FFFFFF;
            padding: 16mm 20mm;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 2.5px solid #000000;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .kop img {
            width: 68px;
            height: auto;
            flex-shrink: 0;
        }
        .kop-text {
            font-family: Arial, Helvetica, sans-serif;
        }
        .kop-title {
            font-size: 14pt;
            font-weight: 700;
            font-style: italic;
            line-height: 1.2;
            letter-spacing: 0.2px;
        }
        .kop-sub {
            font-size: 8.8pt;
            line-height: 1.35;
            margin-top: 2px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 18px;
        }
        .meta-table {
            border-collapse: collapse;
        }
        .meta-table td {
            vertical-align: top;
            padding: 1.5px 4px 1.5px 0;
        }
        .meta-label {
            width: 78px;
        }
        .meta-colon {
            width: 12px;
        }
        .tgl-kanan {
            white-space: nowrap;
            text-align: right;
        }
        .tujuan {
            margin-bottom: 16px;
        }
        .isi {
            text-align: justify;
            white-space: pre-line;
            margin-bottom: 12px;
        }
        .wbk {
            text-align: justify;
            margin-bottom: 10px;
        }
        .penutup {
            margin-bottom: 24px;
        }
        .ttd-wrap {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        .ttd-box {
            width: 220px;
        }
        .ttd-space {
            height: 58px;
        }
        .tembusan {
            font-size: 10pt;
            margin-bottom: 16px;
        }
        .tembusan ol {
            margin: 4px 0 0 18px;
            padding: 0;
        }
        .footer-berakhlak {
            margin-top: auto;
            padding-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .footer-berakhlak img {
            height: 40px;
            width: auto;
        }
        @media print {
            body {
                background: #FFFFFF;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                width: auto;
                min-height: 265mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
        body.embed-mode {
            background: #FFFFFF;
        }
        body.embed-mode .sheet {
            width: 100%;
            min-height: auto;
            margin: 0;
            padding: 12mm 14mm;
            box-shadow: none;
        }
    </style>
</head>
<body class="{{ (request()->boolean('embed') || ($isPreview ?? false)) ? 'embed-mode' : '' }}">
    @if (!request()->boolean('embed') && !($isPreview ?? false) && $surat->exists)
    <div class="toolbar">
        <div>Pratinjau Dokumen: <strong>{{ $surat->nomor_lengkap }}</strong></div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-white" onclick="window.print()">Cetak / Simpan PDF</button>
            <a href="{{ route('surat-keluar.docx', $surat) }}" class="btn btn-outline">Unduh Word (.docx)</a>
            <a href="{{ url('/admin/surat-keluars/' . $surat->id) }}" class="btn btn-outline">Kembali</a>
        </div>
    </div>
    @endif

    <div class="sheet">
        <div>
            <div class="kop">
                @if (file_exists(public_path('images/logo-bps.png')))
                    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS">
                @endif
                <div class="kop-text">
                    <div class="kop-title">BADAN PUSAT STATISTIK</div>
                    <div class="kop-title">KOTA LUBUK LINGGAU</div>
                    <div class="kop-sub">
                        Jalan Perumdam No.01 Kelurahan Lubuk Tanjung, Kota Lubuk Linggau 31614<br>
                        Telp dan Fax: (0733) 323693<br>
                        Homepage: http://www.lubuklinggaukota.bps.go.id &nbsp; E-mail: bps1674@bps.go.id
                    </div>
                </div>
            </div>

            <div class="meta-row">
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
                <div class="tgl-kanan">
                    Lubuk Linggau, {{ ($surat->tanggal_surat ?? now())->locale('id')->translatedFormat('j F Y') }}
                </div>
            </div>

            <div class="tujuan">
                <strong>Yth. {{ $surat->alamat_tujuan ?: '-' }}</strong><br>
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $surat->tempat_tujuan ?: 'di tempat' }}
            </div>

            <div class="isi">{{ trim((string) ($surat->isi_surat ?? '')) !== '' ? $surat->isi_surat : \App\Models\SuratKeluar::defaultIsiUntukJenis($surat->jenis) }}</div>

            <div class="wbk">
                Dalam rangka mendukung WBK dan WBBM, BPS Kota Lubuk Linggau berkomitmen menjaga integritas dan memegang teguh nilai-nilai ASN BerAKHLAK. Apabila dalam pelayanan kami terdapat penyimpangan/pelanggaran kode etik, mohon berkenan melaporkan melalui lapor.go.id atau WA : 0822-7877-9667.
            </div>

            <div class="penutup">
                Demikian disampaikan, atas perhatian dan kerjasamanya disampaikan terima kasih.
            </div>

            <div class="ttd-wrap">
                <div class="ttd-box">
                    <div>{{ $surat->penandatangan_jabatan ?: 'Kepala,' }}</div>
                    <div class="ttd-space"></div>
                    <div><strong>{{ $surat->penandatangan_nama ?: 'Uray Naviandi' }}</strong></div>
                </div>
            </div>

            @php
                $tembusanList = array_values(array_filter(
                    array_map('trim', preg_split('/\r?\n/', (string) ($surat->tembusan ?? ''))),
                    fn ($l) => $l !== ''
                ));
            @endphp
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
        </div>

        @if (file_exists(public_path('images/logo-berakhlak.png')) || file_exists(public_path('images/logo-bangga.png')))
            <div class="footer-berakhlak">
                @if (file_exists(public_path('images/logo-berakhlak.png')))
                    <img src="{{ asset('images/logo-berakhlak.png') }}" alt="BerAKHLAK">
                @endif
                @if (file_exists(public_path('images/logo-bangga.png')))
                    <img src="{{ asset('images/logo-bangga.png') }}" alt="Bangga Melayani Bangsa">
                @endif
            </div>
        @endif
    </div>
    @if (request()->boolean('print'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>

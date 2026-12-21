<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $surat->nomor_lengkap }} — Cetak Surat</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 20mm 22mm 20mm;
            @top-left { content: none; }
            @top-center { content: none; }
            @top-right { content: none; }
            @bottom-left { content: none; }
            @bottom-center { content: none; }
            @bottom-right { content: none; }
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background: #525659;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: #323639;
            color: #F1F5F9;
            height: 48px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 13px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
        }
        .toolbar-title {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .badge-a4 {
            background: rgba(255, 255, 255, 0.14);
            color: #E2E8F0;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
            letter-spacing: 0.3px;
        }
        .toolbar-zoom {
            display: flex;
            align-items: center;
            gap: 4px;
            background: rgba(0, 0, 0, 0.25);
            padding: 3px 6px;
            border-radius: 6px;
        }
        .zoom-btn {
            background: transparent;
            color: #E2E8F0;
            border: none;
            width: 26px;
            height: 26px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .zoom-btn:hover {
            background: rgba(255, 255, 255, 0.14);
        }
        .zoom-label {
            min-width: 48px;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            color: #F8FAFC;
            cursor: pointer;
            background: transparent;
            border: none;
            padding: 3px 6px;
            border-radius: 4px;
        }
        .zoom-label:hover {
            background: rgba(255, 255, 255, 0.12);
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 12.5px;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background 0.15s ease;
        }
        .btn-white {
            background: #2563EB;
            color: #FFFFFF;
        }
        .btn-white:hover {
            background: #1D4ED8;
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.12);
            color: #F8FAFC;
            border: 1px solid rgba(255, 255, 255, 0.22);
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.22);
        }
        .pdf-viewport {
            padding: 24px 16px 36px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: calc(100vh - 48px);
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 16mm 20mm;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.45);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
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
            width: 250px;
            text-align: center;
        }
        .ttd-space {
            height: 82px;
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
            padding-top: 14px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 16px;
        }
        .footer-berakhlak img {
            height: 38px;
            width: auto;
        }
        @media print {
            html, body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .toolbar {
                display: none !important;
            }
            .pdf-viewport {
                padding: 0 !important;
                background: #FFFFFF !important;
                display: block !important;
                min-height: auto !important;
            }
            .sheet {
                zoom: 1 !important;
                width: auto !important;
                min-height: 259mm !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
            .ttd-wrap,
            .tembusan,
            .footer-berakhlak {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .isi, .wbk, .penutup {
                orphans: 3;
                widows: 3;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-title">
            <span class="badge-a4">A4</span>
            <strong>{{ $surat->nomor_lengkap }}</strong>
        </div>
        <div class="toolbar-zoom">
            <button type="button" class="zoom-btn" onclick="sipadaZoom(-0.1)" title="Perkecil">−</button>
            <button type="button" class="zoom-label" id="sipada-zoom-label" onclick="sipadaFitWidth()" title="Sesuaikan lebar">Fit</button>
            <button type="button" class="zoom-btn" onclick="sipadaZoom(0.1)" title="Perbesar">+</button>
        </div>
        <div class="toolbar-actions">
            @unless ($isPreview ?? false)
                <button type="button" class="btn btn-white" onclick="sipadaPrint()">Print</button>
            @endunless
            @if ($surat->exists)
                <a href="{{ route('surat-keluar.pdf', $surat) }}" class="btn btn-outline">Unduh PDF</a>
                <a href="{{ route('surat-keluar.docx', $surat) }}" class="btn btn-outline">Unduh Word (.docx)</a>
            @endif
            @if (!request()->boolean('embed') && !($isPreview ?? false) && $surat->exists)
                <a href="{{ url('/admin/surat-keluars/' . $surat->id) }}" class="btn btn-outline">Kembali</a>
            @endif
        </div>
    </div>

    <div class="pdf-viewport" id="sipada-pdf-viewport">
    <div class="sheet" id="sipada-a4-sheet" style="{{ ($surat->jenis === 'Nota Dinas') ? "font-family: Arial, Helvetica, sans-serif;" : '' }}">
        @if ($surat->jenis === 'Nota Dinas')
            <div>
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
                        <td>{{ ($surat->tanggal_surat ?? now())->locale('id')->translatedFormat('j F Y') }}</td>
                    </tr>
                </table>

                <div class="isi" style="margin-bottom: 24px;">{{ trim((string) ($surat->isi_surat ?? '')) !== '' ? $surat->isi_surat : \App\Models\SuratKeluar::defaultIsiUntukJenis('Nota Dinas') }}</div>

                <div class="ttd-wrap">
                    <div class="ttd-box">
                        <div class="ttd-space"></div>
                        <div>{{ $surat->penandatangan_nama ?: 'Uray Naviandi, SST, M.Si.' }}</div>
                    </div>
                </div>
            </div>
        @else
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
                    <div>{{ $surat->penandatangan_jabatan ?: 'Kepala BPS Kota Lubuk Linggau' }}</div>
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

        @if ($surat->jenis !== 'Nota Dinas' && (file_exists(public_path('images/logo-berakhlak.png')) || file_exists(public_path('images/logo-bangga.png'))))
            <div class="footer-berakhlak">
                @if (file_exists(public_path('images/logo-berakhlak.png')))
                    <img src="{{ asset('images/logo-berakhlak.png') }}" alt="BerAKHLAK">
                @endif
                @if (file_exists(public_path('images/logo-bangga.png')))
                    <img src="{{ asset('images/logo-bangga.png') }}" alt="Bangga Melayani Bangsa">
                @endif
            </div>
        @endif
        @endif
    </div>
    </div>
    <script>
        (function () {
            var currentZoom = 1;
            var isManualZoom = false;

            function applyZoom(z) {
                var sheet = document.getElementById('sipada-a4-sheet');
                var label = document.getElementById('sipada-zoom-label');
                if (!sheet) return;
                currentZoom = Math.max(0.45, Math.min(1.5, z));
                sheet.style.zoom = String(currentZoom);
                if (label) {
                    label.textContent = Math.round(currentZoom * 100) + '%';
                }
            }

            window.sipadaFitWidth = function () {
                isManualZoom = false;
                var viewport = document.getElementById('sipada-pdf-viewport');
                if (!viewport) return;
                var available = viewport.clientWidth - 40;
                var a4Px = 794; // 210mm at 96dpi
                if (available > 0 && available < a4Px) {
                    applyZoom(available / a4Px);
                } else {
                    applyZoom(1);
                }
            };

            window.sipadaZoom = function (delta) {
                isManualZoom = true;
                applyZoom(currentZoom + delta);
            };

            window.sipadaPrint = function () {
                if (window.self !== window.top) {
                    var w = window.open('', '_blank');
                    if (w) {
                        var html = document.documentElement.outerHTML.replace(/<script[\s\S]*?<\/script>/gi, '');
                        w.document.open();
                        w.document.write('<!DOCTYPE html>' + html);
                        w.document.close();
                        w.focus();
                        setTimeout(function () { w.print(); }, 350);
                        return;
                    }
                }
                window.print();
            };

            window.sipadaClosePreview = function () {
                try {
                    var btn = window.parent && window.parent.document
                        ? window.parent.document.querySelector('.fi-modal-close-btn')
                        : null;
                    if (btn) {
                        btn.click();
                        return;
                    }
                    if (window.parent) {
                        window.parent.dispatchEvent(new KeyboardEvent('keydown', {
                            key: 'Escape',
                            code: 'Escape',
                            keyCode: 27,
                            which: 27,
                            bubbles: true
                        }));
                    }
                } catch (e) {}
            };

            window.addEventListener('load', window.sipadaFitWidth);
            window.addEventListener('resize', function () {
                if (!isManualZoom) {
                    window.sipadaFitWidth();
                }
            });
        })();
    </script>
    @if (request()->boolean('print'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>

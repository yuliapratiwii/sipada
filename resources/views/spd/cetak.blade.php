<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $peserta->nomor_spd ?: 'SPD' }} — Surat Perjalanan Dinas</title>
    <style>
        @page {
            size: A4;
            margin: 14mm 16mm;
            @top-left { content: none; }
            @top-center { content: none; }
            @top-right { content: none; }
            @bottom-left { content: none; }
            @bottom-center { content: none; }
            @bottom-right { content: none; }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background: #525659;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 9.5pt;
            line-height: 1.35;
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
        .toolbar-title { display: flex; align-items: center; gap: 8px; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge-a4 { background: rgba(255,255,255,0.14); color: #E2E8F0; font-size: 11px; font-weight: 600; padding: 2px 7px; border-radius: 4px; }
        .toolbar-zoom { display: flex; align-items: center; gap: 4px; background: rgba(0,0,0,0.25); padding: 3px 6px; border-radius: 6px; }
        .zoom-btn { background: transparent; color: #E2E8F0; border: none; width: 26px; height: 26px; border-radius: 4px; cursor: pointer; font-size: 15px; font-weight: 600; }
        .zoom-btn:hover { background: rgba(255,255,255,0.14); }
        .zoom-label { min-width: 48px; text-align: center; font-size: 12px; font-weight: 600; color: #F8FAFC; cursor: pointer; background: transparent; border: none; padding: 3px 6px; border-radius: 4px; }
        .toolbar-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 5px; font-weight: 600; font-size: 12.5px; text-decoration: none; cursor: pointer; border: none; }
        .btn-white { background: #2563EB; color: #FFFFFF; }
        .btn-outline { background: rgba(255,255,255,0.12); color: #F8FAFC; border: 1px solid rgba(255,255,255,0.22); }
        .pdf-viewport { padding: 24px 16px 36px; display: flex; justify-content: center; align-items: flex-start; min-height: calc(100vh - 48px); }
        .sheet { width: 210mm; min-height: 297mm; background: #FFFFFF; padding: 14mm 16mm; box-shadow: 0 4px 20px rgba(0,0,0,0.45); }
        .spd-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; }
        .spd-title { text-align: center; font-weight: bold; text-decoration: underline; font-size: 10.5pt; margin: 10px 0 12px; }
        table.spd-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.spd-table td { border: 1px solid #000000; padding: 4px 6px; vertical-align: top; }
        .col-no { width: 26px; text-align: center; }
        .col-label { width: 38%; }
        .sub-grid { width: 100%; border-collapse: collapse; }
        .sub-grid td { border: none !important; padding: 1px 4px 1px 0 !important; }
        .pengikut-head { display: flex; border-bottom: 1px solid #000; margin: -4px -6px 0; }
        .pengikut-head div { padding: 4px 6px; width: 50%; }
        .pengikut-head div:first-child { border-right: 1px solid #000; width: 35%; }
        .pengikut-head div:last-child { width: 65%; }
        .pengikut-empty { display: flex; margin: 0 -6px -4px; height: 22px; }
        .pengikut-empty div:first-child { border-right: 1px solid #000; width: 35%; }
        .pengikut-empty div:last-child { width: 65%; }
        .ttd-wrap { display: flex; justify-content: flex-end; margin-top: 8px; margin-bottom: 14px; }
        .ttd-box { width: 250px; }
        .ttd-center { text-align: center; margin-top: 8px; }
        .ttd-space { height: 52px; }
        .tembusan { font-size: 8.5pt; }
        @media print {
            html, body { background: #FFFFFF !important; margin: 0 !important; }
            .toolbar { display: none !important; }
            .pdf-viewport { padding: 0 !important; background: #FFFFFF !important; display: block !important; }
            .sheet { zoom: 1 !important; width: auto !important; min-height: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-title">
            <span class="badge-a4">A4 SPD</span>
            <strong>{{ $peserta->nomor_spd ?: 'SPD' }}</strong>
        </div>
        <div class="toolbar-zoom">
            <button type="button" class="zoom-btn" onclick="sipadaZoom(-0.1)">−</button>
            <button type="button" class="zoom-label" id="sipada-zoom-label" onclick="sipadaFitWidth()">Fit</button>
            <button type="button" class="zoom-btn" onclick="sipadaZoom(0.1)">+</button>
        </div>
        <div class="toolbar-actions">
            @if (!($isPreview ?? false) && $peserta->exists)
                <button type="button" class="btn btn-white" onclick="sipadaPrint()">Print</button>
                <a href="{{ route('spd.pdf', $peserta) }}" class="btn btn-outline">Unduh PDF</a>
                <a href="{{ route('spd.docx', $peserta) }}" class="btn btn-outline">Unduh Word (.docx)</a>
                @unless (request()->boolean('embed'))
                    <a href="{{ url('/admin/surat-tugas/' . $peserta->id) }}" class="btn btn-outline">Kembali</a>
                @endunless
            @else
                <span class="badge-a4">DRAF</span>
            @endif
        </div>
    </div>

    <div class="pdf-viewport" id="sipada-pdf-viewport">
        <div class="sheet" id="sipada-a4-sheet">
            <div class="spd-header">
                <div>
                    <div>BADAN PUSAT STATISTIK</div>
                    <div>KOTA LUBUK LINGGAU</div>
                </div>
                <table>
                    <tr><td style="padding-right: 8px;">Nomor</td><td>: {{ $peserta->nomor_spd ?: '-' }}</td></tr>
                    <tr><td style="padding-right: 8px;">Lembar</td><td>:</td></tr>
                </table>
            </div>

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
                    <td>
                        <div class="pengikut-head">
                            <div>Umur</div>
                            <div>Hubungan keluarga/keterangan</div>
                        </div>
                        <div class="pengikut-empty">
                            <div></div>
                            <div></div>
                        </div>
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
                <div class="ttd-box">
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
            </div>

            <div class="tembusan">
                <div>Tembusan disampaikan kepada:</div>
                <div>1.</div>
                <div>2.</div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var currentZoom = 1, isManualZoom = false;
            function applyZoom(z) {
                var sheet = document.getElementById('sipada-a4-sheet');
                var label = document.getElementById('sipada-zoom-label');
                if (!sheet) return;
                currentZoom = Math.max(0.45, Math.min(1.5, z));
                sheet.style.zoom = String(currentZoom);
                if (label) label.textContent = Math.round(currentZoom * 100) + '%';
            }
            window.sipadaFitWidth = function () {
                isManualZoom = false;
                var vp = document.getElementById('sipada-pdf-viewport');
                if (!vp) return;
                var av = vp.clientWidth - 40, a4Px = 794;
                applyZoom(av > 0 && av < a4Px ? av / a4Px : 1);
            };
            window.sipadaZoom = function (d) { isManualZoom = true; applyZoom(currentZoom + d); };
            window.sipadaPrint = function () {
                if (window.self !== window.top) {
                    var w = window.open('', '_blank');
                    if (w) {
                        var html = document.documentElement.outerHTML.replace(/<script[\s\S]*?<\/script>/gi, '');
                        w.document.open(); w.document.write('<!DOCTYPE html>' + html); w.document.close(); w.focus();
                        setTimeout(function () { w.print(); }, 350);
                        return;
                    }
                }
                window.print();
            };
            window.addEventListener('load', window.sipadaFitWidth);
            window.addEventListener('resize', function () { if (!isManualZoom) window.sipadaFitWidth(); });
        })();
    </script>
    @if (request()->boolean('print'))
        <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 250); });</script>
    @endif
</body>
</html>

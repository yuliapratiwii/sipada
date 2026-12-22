<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $nomorSurat }} — Surat Tugas</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 20mm;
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
            font-size: 10.5pt;
            line-height: 1.4;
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
        .sheet { width: 210mm; min-height: 297mm; background: #FFFFFF; padding: 16mm 20mm; box-shadow: 0 4px 20px rgba(0,0,0,0.45); }
        .kop-center { text-align: center; margin-bottom: 18px; }
        .kop-center img { width: 64px; height: auto; margin-bottom: 6px; }
        .kop-title { font-family: Arial, Helvetica, sans-serif; font-size: 12pt; font-weight: 700; font-style: italic; line-height: 1.25; }
        .st-title { text-align: center; font-size: 11pt; line-height: 1.4; margin-bottom: 18px; }
        table.st-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.st-table td { vertical-align: top; padding: 3px 4px 6px 0; }
        .col-label { width: 110px; }
        .col-colon { width: 16px; }
        .justify-text { text-align: justify; }
        .list-line { margin-bottom: 3px; text-align: justify; }
        .memberi-tugas { text-align: center; margin: 14px 0; font-size: 10.5pt; }
        .ttd-wrap { display: flex; justify-content: flex-end; margin-top: 26px; }
        .ttd-box { width: 250px; }
        .ttd-space { height: 68px; }
        @media print {
            html, body { background: #FFFFFF !important; margin: 0 !important; }
            .toolbar { display: none !important; }
            .pdf-viewport { padding: 0 !important; background: #FFFFFF !important; display: block !important; }
            .sheet { zoom: 1 !important; width: auto !important; min-height: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
            .ttd-wrap { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-title">
            <span class="badge-a4">A4 SURAT TUGAS</span>
            <strong>{{ $nomorSurat }}</strong>
        </div>
        <div class="toolbar-zoom">
            <button type="button" class="zoom-btn" onclick="sipadaZoom(-0.1)">−</button>
            <button type="button" class="zoom-label" id="sipada-zoom-label" onclick="sipadaFitWidth()">Fit</button>
            <button type="button" class="zoom-btn" onclick="sipadaZoom(0.1)">+</button>
        </div>
        <div class="toolbar-actions">
            @if (!($isPreview ?? false) && $st->exists)
                <button type="button" class="btn btn-white" onclick="sipadaPrint()">Print</button>
                <a href="{{ route('surat-tugas.pdf', $st) }}" class="btn btn-outline">Unduh PDF</a>
                <a href="{{ route('surat-tugas.docx', $st) }}" class="btn btn-outline">Unduh Word (.docx)</a>
            @else
                <span class="badge-a4">DRAF</span>
            @endif
        </div>
    </div>

    <div class="pdf-viewport" id="sipada-pdf-viewport">
        <div class="sheet" id="sipada-a4-sheet">
            <div class="kop-center">
                @if (file_exists(public_path('images/logo-bps.png')))
                    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS">
                @endif
                <div class="kop-title">BADAN PUSAT STATISTIK</div>
                <div class="kop-title">KOTA LUBUK LINGGAU</div>
            </div>

            <div class="st-title">
                <div>SURAT TUGAS</div>
                <div>NOMOR {{ $nomorSurat }}</div>
            </div>

            <table class="st-table">
                <tr>
                    <td class="col-label">Menimbang</td>
                    <td class="col-colon">:</td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse;">
                            @foreach ($menimbangLines as $line)
                                @if (preg_match('/^([a-z0-9]+\.)\s+(.*)$/iu', $line, $m))
                                    <tr>
                                        <td style="width: 22px; padding: 0 0 3px 0; vertical-align: top;">{{ $m[1] }}</td>
                                        <td style="padding: 0 0 3px 0; text-align: justify;">{{ $m[2] }}</td>
                                    </tr>
                                @else
                                    <tr><td colspan="2" style="padding: 0 0 3px 0; text-align: justify;">{{ $line }}</td></tr>
                                @endif
                            @endforeach
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="col-label">Mengingat</td>
                    <td class="col-colon">:</td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse;">
                            @foreach ($mengingatList as $line)
                                @if (preg_match('/^([a-z0-9]+\.)\s+(.*)$/iu', $line, $m))
                                    <tr>
                                        <td style="width: 22px; padding: 0 0 3px 0; vertical-align: top;">{{ $m[1] }}</td>
                                        <td style="padding: 0 0 3px 0; text-align: justify;">{{ $m[2] }}</td>
                                    </tr>
                                @else
                                    <tr><td colspan="2" style="padding: 0 0 3px 0; text-align: justify;">{{ $line }}</td></tr>
                                @endif
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>

            <div class="memberi-tugas">Memberi Tugas</div>

            <table class="st-table">
                <tr>
                    <td class="col-label">Kepada</td>
                    <td class="col-colon">:</td>
                    <td>
                        @if ($pesertaList->isEmpty())
                            <div>-</div>
                        @elseif ($pesertaList->count() === 1)
                            @php $p = $pesertaList->first(); @endphp
                            <div>{{ $p->nama_lengkap }}</div>
                            @if (filled($p->jabatan))
                                <div>{{ $p->jabatan }}</div>
                            @endif
                        @else
                            @foreach ($pesertaList as $p)
                                <div style="margin-bottom: 4px;">
                                    <div>{{ $loop->iteration }}. {{ $p->nama_lengkap }}</div>
                                    @if (filled($p->jabatan))
                                        <div style="padding-left: 16px;">{{ $p->jabatan }}</div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="col-label">Untuk</td>
                    <td class="col-colon">:</td>
                    <td class="justify-text">{{ $st->tugas ?: '-' }}</td>
                </tr>
            </table>

            <div class="ttd-wrap">
                <div class="ttd-box">
                    <div style="margin-bottom: 10px;">Lubuk Linggau, {{ $tglSurat }}</div>
                    <div>Kepala Badan Pusat Statistik</div>
                    <div>Kota Lubuk Linggau,</div>
                    <div class="ttd-space"></div>
                    <div>{{ $kepalaNama }}</div>
                </div>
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

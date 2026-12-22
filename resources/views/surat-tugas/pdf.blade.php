<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $nomorSurat }} — Surat Tugas</title>
    <style>
        @page {
            size: A4;
            margin: 16mm 20mm;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 10.5pt;
            line-height: 1.4;
        }
        .kop-center { text-align: center; margin-bottom: 16px; }
        .kop-center img { width: 62px; height: auto; margin-bottom: 6px; }
        .kop-title { font-family: Arial, Helvetica, sans-serif; font-size: 12pt; font-weight: bold; font-style: italic; line-height: 1.25; }
        .st-title { text-align: center; font-size: 11pt; line-height: 1.4; margin-bottom: 18px; }
        table.st-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.st-table td { vertical-align: top; padding: 3px 4px 6px 0; }
        .col-label { width: 105px; }
        .col-colon { width: 14px; }
        .list-line { margin-bottom: 3px; text-align: justify; }
        .memberi-tugas { text-align: center; margin: 14px 0; font-size: 10.5pt; }
        .ttd-wrap { width: 250px; margin-left: auto; margin-top: 24px; page-break-inside: avoid; }
        .ttd-space { height: 64px; }
    </style>
</head>
<body>
    <div class="kop-center">
        @if (file_exists(public_path('images/logo-bps.png')))
            <img src="{{ public_path('images/logo-bps.png') }}" alt="Logo BPS">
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
            <td style="text-align: justify;">{{ $st->tugas ?: '-' }}</td>
        </tr>
    </table>

    <div class="ttd-wrap">
        <div style="margin-bottom: 10px;">Lubuk Linggau, {{ $tglSurat }}</div>
        <div>Kepala Badan Pusat Statistik</div>
        <div>Kota Lubuk Linggau,</div>
        <div class="ttd-space"></div>
        <div>{{ $kepalaNama }}</div>
    </div>
</body>
</html>

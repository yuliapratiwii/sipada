<?php

namespace App\Console\Commands;

use App\Services\PenomoranService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class ConcurrentIssueTestCommand extends Command
{
    protected $signature = 'sipada:concurrent-issue {userId} {--database=sipada_test}';
    protected $description = 'Internal helper command for multi-process concurrency testing on MySQL';
    protected $hidden = true;

    public function handle(PenomoranService $service): int
    {
        $dbName = $this->option('database');
        if ($dbName) {
            Config::set('database.connections.mysql.database', $dbName);
            DB::purge('mysql');
        }

        $surat = $service->terbitkanSuratKeluar([
            'jenis' => 'Surat Undangan',
            'kode_arsip' => 'VS.600',
            'perihal' => 'Tes Konkurensi ' . uniqid(),
            'tanggal_surat' => '2026-03-01',
            'tahun' => 2026,
        ], (int) $this->argument('userId'), '127.0.0.1');

        $this->line($surat->nomor_lengkap);

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity-logs:prune {--days=90 : Jumlah hari retensi log sebelum dihapus}';

    protected $description = 'Menghapus activity_logs yang melewati masa retensi untuk menjaga minimisasi data PII.';

    public function handle(): int
    {
        $days = max(7, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = DB::table('activity_logs')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Berhasil menghapus {$deleted} baris activity_logs sebelum {$cutoff->toDateTimeString()}.");

        return self::SUCCESS;
    }
}

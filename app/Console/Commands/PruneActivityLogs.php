<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity-logs:prune';

    protected $description = 'Delete activity logs older than two months';

    public function handle(): int
    {
        $cutoff = CarbonImmutable::now('Asia/Jakarta')->subMonths(2)->utc();
        $deleted = 0;

        ActivityLog::query()
            ->where('created_at', '<', $cutoff)
            ->chunkById(500, function ($activities) use (&$deleted) {
                $deleted += ActivityLog::query()
                    ->whereIn('id_log', $activities->modelKeys())
                    ->delete();
            }, 'id_log');

        $this->info("Deleted {$deleted} activity logs older than {$cutoff->toDateTimeString()} UTC.");

        return self::SUCCESS;
    }
}

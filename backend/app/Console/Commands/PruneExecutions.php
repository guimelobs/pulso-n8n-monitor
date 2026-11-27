<?php

namespace App\Console\Commands;

use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\Execution;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monitor:prune {--days= : Keep this many days of history (defaults to MONITOR_RETENTION_DAYS)}')]
#[Description('Delete executions and resolved alerts older than the retention period')]
class PruneExecutions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('monitor.retention_days'));

        if ($days < 1) {
            $this->error('Retention must be at least 1 day.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $deletedExecutions = 0;

        do {
            $deleted = Execution::query()
                ->whereIn('id', Execution::query()->where('finished_at', '<', $cutoff)->limit(1000)->select('id'))
                ->delete();

            $deletedExecutions += $deleted;
        } while ($deleted > 0);

        $deletedAlerts = Alert::query()
            ->where('status', AlertStatus::Resolved)
            ->where('resolved_at', '<', $cutoff)
            ->delete();

        $this->info("Removed {$deletedExecutions} executions and {$deletedAlerts} resolved alerts older than {$days} days.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Actions;

use App\Enums\AlertStatus;
use App\Enums\ExecutionStatus;
use App\Jobs\SendAlertNotification;
use App\Models\Alert;
use App\Models\Execution;
use Illuminate\Support\Facades\Cache;

class UpdateWorkflowAlert
{
    /**
     * Open, escalate or resolve the workflow alert based on the latest execution.
     *
     * Failures open (or increment) a single open alert per workflow; the next
     * success resolves it. A cache lock keeps concurrent webhooks for the same
     * workflow from opening duplicate alerts.
     */
    public function handle(Execution $execution): void
    {
        Cache::lock("workflow-alert:{$execution->workflow_id}", 10)->block(5, function () use ($execution): void {
            $openAlert = Alert::query()
                ->where('workflow_id', $execution->workflow_id)
                ->where('status', AlertStatus::Open)
                ->latest('id')
                ->first();

            if ($execution->status === ExecutionStatus::Success) {
                $this->recover($openAlert);

                return;
            }

            $this->registerFailure($execution, $openAlert);
        });
    }

    private function registerFailure(Execution $execution, ?Alert $openAlert): void
    {
        if ($openAlert === null) {
            $openAlert = Alert::query()->create([
                'workflow_id' => $execution->workflow_id,
                'status' => AlertStatus::Open,
                'failure_count' => 1,
                'last_error_message' => $execution->error_message,
                'first_failed_at' => $execution->finished_at,
                'last_failed_at' => $execution->finished_at,
            ]);
        } else {
            $openAlert->update([
                'failure_count' => $openAlert->failure_count + 1,
                'last_error_message' => $execution->error_message,
                'last_failed_at' => $execution->finished_at,
            ]);
        }

        $reachedThreshold = $openAlert->failure_count >= config('monitor.alerts.failure_threshold');

        if ($reachedThreshold && $openAlert->notified_at === null && filled(config('monitor.alerts.webhook_url'))) {
            $openAlert->update(['notified_at' => now()]);

            SendAlertNotification::dispatchAfterResponse($openAlert, SendAlertNotification::Opened);
        }
    }

    private function recover(?Alert $openAlert): void
    {
        if ($openAlert === null) {
            return;
        }

        $openAlert->resolve('auto');

        if ($openAlert->notified_at !== null && filled(config('monitor.alerts.webhook_url'))) {
            SendAlertNotification::dispatchAfterResponse($openAlert, SendAlertNotification::Recovered);
        }
    }
}

<?php

namespace App\Actions;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordExecution
{
    public function __construct(public UpdateWorkflowAlert $updateWorkflowAlert) {}

    /**
     * Store (or update) an execution reported by n8n and re-evaluate the workflow alert.
     *
     * @param  array{
     *     workflow_id: string,
     *     workflow_name: string,
     *     execution_id?: string|null,
     *     status: string,
     *     mode?: string|null,
     *     started_at?: string|null,
     *     finished_at?: string|null,
     *     duration_ms?: int|null,
     *     error_message?: string|null,
     *     error_node?: string|null,
     *     payload?: array<string, mixed>|null,
     * }  $data
     */
    public function handle(array $data): Execution
    {
        $status = ExecutionStatus::from($data['status']);
        // n8n sends local times with an offset (e.g. "-03:00"); everything is stored in UTC.
        $startedAt = isset($data['started_at']) ? Carbon::parse($data['started_at'])->utc() : null;
        $finishedAt = isset($data['finished_at']) ? Carbon::parse($data['finished_at'])->utc() : now();

        if ($startedAt !== null && $startedAt->greaterThan($finishedAt)) {
            // n8n's clock is ahead of ours and no finish time was sent: trust n8n's start time.
            $finishedAt = $startedAt->copy();
        }

        $durationMs = $data['duration_ms'] ?? ($startedAt !== null
            ? (int) max(0, $startedAt->diffInMilliseconds($finishedAt))
            : null);

        $execution = DB::transaction(function () use ($data, $status, $startedAt, $finishedAt, $durationMs): Execution {
            Workflow::query()->upsert(
                [['n8n_id' => $data['workflow_id'], 'name' => $data['workflow_name'], 'created_at' => now(), 'updated_at' => now()]],
                uniqueBy: ['n8n_id'],
                update: ['name', 'updated_at'],
            );

            $workflow = Workflow::query()->where('n8n_id', $data['workflow_id'])->firstOrFail();

            $execution = Execution::query()->updateOrCreate(
                [
                    'workflow_id' => $workflow->id,
                    'n8n_execution_id' => $data['execution_id'] ?? 'auto-'.Str::uuid7(),
                ],
                [
                    'status' => $status,
                    'mode' => $data['mode'] ?? null,
                    'started_at' => $startedAt,
                    'finished_at' => $finishedAt,
                    'duration_ms' => $durationMs,
                    'error_message' => $status === ExecutionStatus::Error ? ($data['error_message'] ?? null) : null,
                    'error_node' => $status === ExecutionStatus::Error ? ($data['error_node'] ?? null) : null,
                    'payload' => $data['payload'] ?? null,
                ],
            );

            if ($workflow->last_execution_at === null || $finishedAt->greaterThan($workflow->last_execution_at)) {
                $workflow->update(['last_execution_at' => $finishedAt]);
            }

            return $execution->setRelation('workflow', $workflow);
        });

        $isNewOutcome = $execution->wasRecentlyCreated || $execution->wasChanged('status');
        $isLatestExecution = $execution->workflow->last_execution_at->equalTo($execution->finished_at);

        if ($isNewOutcome && $isLatestExecution) {
            $this->updateWorkflowAlert->handle($execution);
        }

        return $execution;
    }
}

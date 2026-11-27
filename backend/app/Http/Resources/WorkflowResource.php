<?php

namespace App\Http\Resources;

use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects the "executions_count", "failed_executions_count" and
 * "executions_avg_duration_ms" aggregates loaded by the controller.
 *
 * @mixin Workflow
 */
class WorkflowResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $total = (int) ($this->executions_count ?? 0);
        $failed = (int) ($this->failed_executions_count ?? 0);

        return [
            'id' => $this->id,
            'n8n_id' => $this->n8n_id,
            'name' => $this->name,
            'last_execution_at' => $this->last_execution_at?->toIso8601ZuluString(),
            'executions' => $total,
            'failures' => $failed,
            'success_rate' => $total > 0 ? round(($total - $failed) / $total * 100, 1) : null,
            'avg_duration_ms' => $this->executions_avg_duration_ms !== null ? (int) round((float) $this->executions_avg_duration_ms) : null,
            'recent' => $this->whenLoaded('recentExecutions', fn (): array => $this->recentExecutions
                ->map(fn (Execution $execution): array => [
                    'id' => $execution->id,
                    'status' => $execution->status,
                    'finished_at' => $execution->finished_at->toIso8601ZuluString(),
                    'duration_ms' => $execution->duration_ms,
                ])
                ->reverse()
                ->values()
                ->all()),
            'open_alert' => $this->whenLoaded('openAlert', fn (): ?AlertResource => $this->openAlert ? new AlertResource($this->openAlert) : null),
        ];
    }
}

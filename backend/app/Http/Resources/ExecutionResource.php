<?php

namespace App\Http\Resources;

use App\Models\Execution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Execution
 */
class ExecutionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'n8n_execution_id' => $this->n8n_execution_id,
            'status' => $this->status,
            'mode' => $this->mode,
            'started_at' => $this->started_at?->toIso8601ZuluString(),
            'finished_at' => $this->finished_at->toIso8601ZuluString(),
            'duration_ms' => $this->duration_ms,
            'error_message' => $this->error_message,
            'error_node' => $this->error_node,
            'payload' => $this->when($request->routeIs('api.v1.executions.show'), $this->payload),
            'workflow' => $this->whenLoaded('workflow', fn (): array => [
                'id' => $this->workflow->id,
                'n8n_id' => $this->workflow->n8n_id,
                'name' => $this->workflow->name,
            ]),
        ];
    }
}

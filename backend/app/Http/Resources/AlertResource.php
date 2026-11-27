<?php

namespace App\Http\Resources;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Alert
 */
class AlertResource extends JsonResource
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
            'status' => $this->status,
            'failure_count' => $this->failure_count,
            'last_error_message' => $this->last_error_message,
            'first_failed_at' => $this->first_failed_at->toIso8601ZuluString(),
            'last_failed_at' => $this->last_failed_at->toIso8601ZuluString(),
            'notified_at' => $this->notified_at?->toIso8601ZuluString(),
            'resolved_at' => $this->resolved_at?->toIso8601ZuluString(),
            'resolved_by' => $this->resolved_by,
            'workflow' => $this->whenLoaded('workflow', fn (): array => [
                'id' => $this->workflow->id,
                'n8n_id' => $this->workflow->n8n_id,
                'name' => $this->workflow->name,
            ]),
        ];
    }
}

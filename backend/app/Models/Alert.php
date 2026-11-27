<?php

namespace App\Models;

use App\Enums\AlertStatus;
use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workflow_id',
    'status',
    'failure_count',
    'last_error_message',
    'first_failed_at',
    'last_failed_at',
    'notified_at',
    'resolved_at',
    'resolved_by',
])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AlertStatus::class,
            'failure_count' => 'integer',
            'first_failed_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'notified_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * Mark the alert as resolved.
     *
     * @param  'auto'|'manual'  $resolvedBy
     */
    public function resolve(string $resolvedBy): void
    {
        $this->update([
            'status' => AlertStatus::Resolved,
            'resolved_at' => now(),
            'resolved_by' => $resolvedBy,
        ]);
    }
}

<?php

namespace App\Models;

use App\Enums\ExecutionStatus;
use Carbon\CarbonInterface;
use Database\Factories\ExecutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workflow_id',
    'n8n_execution_id',
    'status',
    'mode',
    'started_at',
    'finished_at',
    'duration_ms',
    'error_message',
    'error_node',
    'payload',
])]
class Execution extends Model
{
    /** @use HasFactory<ExecutionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ExecutionStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_ms' => 'integer',
            'payload' => 'array',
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
     * Limit the query to executions that finished after the given moment.
     *
     * @param  Builder<Execution>  $query
     */
    #[Scope]
    protected function finishedSince(Builder $query, CarbonInterface $since): void
    {
        $query->where('finished_at', '>=', $since);
    }
}

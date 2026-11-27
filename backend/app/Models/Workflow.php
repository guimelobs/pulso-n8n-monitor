<?php

namespace App\Models;

use App\Enums\AlertStatus;
use Database\Factories\WorkflowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['n8n_id', 'name', 'last_execution_at'])]
class Workflow extends Model
{
    /** @use HasFactory<WorkflowFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_execution_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Execution, $this>
     */
    public function executions(): HasMany
    {
        return $this->hasMany(Execution::class);
    }

    /**
     * The most recent executions, newest first (for the "pulse" strip).
     *
     * @return HasMany<Execution, $this>
     */
    public function recentExecutions(): HasMany
    {
        return $this->hasMany(Execution::class)->latest('finished_at')->latest('id')->limit(40);
    }

    /**
     * @return HasMany<Alert, $this>
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    /**
     * The alert currently open for this workflow, if any.
     *
     * @return HasOne<Alert, $this>
     */
    public function openAlert(): HasOne
    {
        return $this->hasOne(Alert::class)->where('status', AlertStatus::Open)->latestOfMany();
    }
}

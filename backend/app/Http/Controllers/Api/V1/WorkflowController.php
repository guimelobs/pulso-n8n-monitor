<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExecutionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowResource;
use App\Models\Workflow;
use App\Support\MetricsWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkflowController extends Controller
{
    /**
     * List workflows with execution stats for the selected window.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $since = MetricsWindow::fromRequest($request)->since;

        $inWindow = fn (Builder $query) => $query->where('finished_at', '>=', $since);

        $workflows = Workflow::query()
            ->with(['openAlert', 'recentExecutions:id,workflow_id,status,finished_at,duration_ms'])
            ->withCount([
                'executions' => $inWindow,
                'executions as failed_executions_count' => fn (Builder $query) => $inWindow($query)->where('status', ExecutionStatus::Error),
            ])
            ->withAvg(['executions' => $inWindow], 'duration_ms')
            ->orderByRaw('last_execution_at is null')
            ->latest('last_execution_at')
            ->get();

        return WorkflowResource::collection($workflows);
    }
}

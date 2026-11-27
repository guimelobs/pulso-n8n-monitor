<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExecutionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ExecutionResource;
use App\Models\Execution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ExecutionController extends Controller
{
    /**
     * List executions, newest first, optionally filtered by status and workflow.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ExecutionStatus::class)],
            'workflow_id' => ['nullable', 'integer', 'exists:workflows,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $executions = Execution::query()
            ->with('workflow')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['workflow_id'] ?? null, fn ($query, int $workflowId) => $query->where('workflow_id', $workflowId))
            ->latest('finished_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return ExecutionResource::collection($executions);
    }

    /**
     * Show a single execution including the raw payload sent by n8n.
     */
    public function show(Execution $execution): ExecutionResource
    {
        return new ExecutionResource($execution->load('workflow'));
    }
}

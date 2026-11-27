<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\RecordExecution;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExecutionRequest;
use App\Http\Resources\ExecutionResource;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    /**
     * Receive an execution report from n8n.
     */
    public function __invoke(StoreExecutionRequest $request, RecordExecution $recordExecution): JsonResponse
    {
        $execution = $recordExecution->handle($request->validated());

        return (new ExecutionResource($execution))
            ->response()
            ->setStatusCode($execution->wasRecentlyCreated ? 201 : 200);
    }
}

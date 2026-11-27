<?php

use App\Http\Controllers\Api\V1\AlertController;
use App\Http\Controllers\Api\V1\ExecutionController;
use App\Http\Controllers\Api\V1\MetricsController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Controllers\Api\V1\WorkflowController;
use App\Http\Middleware\VerifyMonitorToken;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('webhooks/n8n', WebhookController::class)
        ->middleware([VerifyMonitorToken::class, 'throttle:600,1'])
        ->name('webhooks.n8n');

    Route::get('metrics/overview', [MetricsController::class, 'overview'])->name('metrics.overview');
    Route::get('metrics/timeline', [MetricsController::class, 'timeline'])->name('metrics.timeline');

    Route::get('workflows', [WorkflowController::class, 'index'])->name('workflows.index');

    Route::get('executions', [ExecutionController::class, 'index'])->name('executions.index');
    Route::get('executions/{execution}', [ExecutionController::class, 'show'])->name('executions.show');

    Route::get('alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::patch('alerts/{alert}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');
});

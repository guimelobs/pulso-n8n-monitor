<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AlertStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AlertController extends Controller
{
    /**
     * List alerts, open ones first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(AlertStatus::class)],
        ]);

        $alerts = Alert::query()
            ->with('workflow')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderByRaw('case when status = ? then 0 else 1 end', [AlertStatus::Open->value])
            ->latest('last_failed_at')
            ->paginate(20)
            ->withQueryString();

        return AlertResource::collection($alerts);
    }

    /**
     * Manually acknowledge and close an open alert.
     */
    public function resolve(Alert $alert): AlertResource
    {
        if ($alert->status === AlertStatus::Open) {
            $alert->resolve('manual');
        }

        return new AlertResource($alert->load('workflow'));
    }
}

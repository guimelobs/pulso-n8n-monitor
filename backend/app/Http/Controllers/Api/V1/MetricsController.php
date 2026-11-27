<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AlertStatus;
use App\Enums\ExecutionStatus;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Execution;
use App\Support\MetricsWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetricsController extends Controller
{
    /**
     * Headline KPIs for the window, plus the previous window for comparison.
     */
    public function overview(Request $request): JsonResponse
    {
        $window = MetricsWindow::fromRequest($request);

        return response()->json([
            'data' => [
                'window' => [
                    'hours' => $window->hours,
                    'since' => $window->since->toIso8601ZuluString(),
                    'until' => $window->until->toIso8601ZuluString(),
                ],
                'current' => $this->summarize($window),
                'previous' => $this->summarize($window->previous()),
                'open_alerts' => Alert::query()->where('status', AlertStatus::Open)->count(),
            ],
        ]);
    }

    /**
     * Success / error counts grouped into time buckets for the chart.
     */
    public function timeline(Request $request): JsonResponse
    {
        $window = MetricsWindow::fromRequest($request);
        $bucketSeconds = $window->bucketMinutes() * 60;
        $firstBucket = intdiv($window->since->getTimestamp(), $bucketSeconds) * $bucketSeconds;

        $buckets = [];

        for ($start = $firstBucket; $start <= $window->until->getTimestamp(); $start += $bucketSeconds) {
            $buckets[$start] = ['success' => 0, 'error' => 0, 'duration_total' => 0, 'duration_count' => 0];
        }

        $rows = $this->executionsIn($window)
            ->toBase()
            ->select(['finished_at', 'status', 'duration_ms'])
            ->cursor();

        foreach ($rows as $row) {
            $timestamp = strtotime($row->finished_at.' UTC');
            $bucket = intdiv($timestamp, $bucketSeconds) * $bucketSeconds;

            if (! isset($buckets[$bucket])) {
                continue;
            }

            $buckets[$bucket][$row->status === ExecutionStatus::Error->value ? 'error' : 'success']++;

            if ($row->duration_ms !== null) {
                $buckets[$bucket]['duration_total'] += (int) $row->duration_ms;
                $buckets[$bucket]['duration_count']++;
            }
        }

        $points = [];

        foreach ($buckets as $start => $bucket) {
            $points[] = [
                'bucket' => gmdate('Y-m-d\TH:i:s\Z', $start),
                'success' => $bucket['success'],
                'error' => $bucket['error'],
                'avg_duration_ms' => $bucket['duration_count'] > 0
                    ? (int) round($bucket['duration_total'] / $bucket['duration_count'])
                    : null,
            ];
        }

        return response()->json([
            'data' => $points,
            'meta' => ['bucket_minutes' => $window->bucketMinutes(), 'hours' => $window->hours],
        ]);
    }

    /**
     * @return array{total: int, success: int, error: int, success_rate: float|null, avg_duration_ms: int|null, p95_duration_ms: int|null, active_workflows: int}
     */
    private function summarize(MetricsWindow $window): array
    {
        $totals = $this->executionsIn($window)
            ->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as errors', [ExecutionStatus::Error->value])
            ->selectRaw('avg(duration_ms) as avg_duration')
            ->selectRaw('count(distinct workflow_id) as workflows')
            ->first();

        $total = (int) $totals->total;
        $errors = (int) $totals->errors;

        return [
            'total' => $total,
            'success' => $total - $errors,
            'error' => $errors,
            'success_rate' => $total > 0 ? round(($total - $errors) / $total * 100, 1) : null,
            'avg_duration_ms' => $totals->avg_duration !== null ? (int) round((float) $totals->avg_duration) : null,
            'p95_duration_ms' => $this->percentileDuration($window, 0.95),
            'active_workflows' => (int) $totals->workflows,
        ];
    }

    /**
     * Nearest-rank percentile, computed with an ORDER BY + OFFSET so it works on any SQL engine.
     */
    private function percentileDuration(MetricsWindow $window, float $percentile): ?int
    {
        $durations = $this->executionsIn($window)->whereNotNull('duration_ms');

        $count = (clone $durations)->count();

        if ($count === 0) {
            return null;
        }

        $offset = (int) ceil($percentile * $count) - 1;

        return (int) $durations->orderBy('duration_ms')->offset($offset)->limit(1)->value('duration_ms');
    }

    /**
     * @return Builder<Execution>
     */
    private function executionsIn(MetricsWindow $window): Builder
    {
        return Execution::query()
            ->where('finished_at', '>=', $window->since)
            ->where('finished_at', '<', $window->until);
    }
}

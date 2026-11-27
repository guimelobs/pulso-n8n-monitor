<?php

namespace Database\Seeders;

use App\Enums\AlertStatus;
use App\Enums\ExecutionStatus;
use App\Models\Alert;
use App\Models\Execution;
use App\Models\Workflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fills the dashboard with 7 days of realistic-looking n8n activity.
 */
class DemoSeeder extends Seeder
{
    /**
     * @var list<array{n8n_id: string, name: string, every_minutes: int, error_rate: float, duration: array{int, int}, errors: list<array{string, string}>, failing_now?: int}>
     */
    private const array Workflows = [
        [
            'n8n_id' => 'crmSync01',
            'name' => 'Sincronizar leads CRM → ERP',
            'every_minutes' => 15,
            'error_rate' => 0.03,
            'duration' => [900, 4200],
            'errors' => [['HTTP Request', 'Request failed with status code 502']],
        ],
        [
            'n8n_id' => 'billing02',
            'name' => 'Notificar faturas vencidas (WhatsApp)',
            'every_minutes' => 60,
            'error_rate' => 0.08,
            'duration' => [2500, 9000],
            'errors' => [['WhatsApp API', 'Rate limit exceeded (429)'], ['Postgres', 'Connection terminated unexpectedly']],
            'failing_now' => 3,
        ],
        [
            'n8n_id' => 'helpdesk03',
            'name' => 'Triagem de chamados do Helpdesk',
            'every_minutes' => 10,
            'error_rate' => 0.02,
            'duration' => [400, 1800],
            'errors' => [['OpenAI', 'The model is overloaded, try again later']],
        ],
        [
            'n8n_id' => 'orders04',
            'name' => 'Importar pedidos do e-commerce',
            'every_minutes' => 30,
            'error_rate' => 0.05,
            'duration' => [1200, 6000],
            'errors' => [['HTTP Request', 'ETIMEDOUT: connection timed out'], ['Code', "Cannot read properties of undefined (reading 'sku')"]],
        ],
        [
            'n8n_id' => 'backup05',
            'name' => 'Backup diário do banco (VPS)',
            'every_minutes' => 1440,
            'error_rate' => 0.0,
            'duration' => [45000, 90000],
            'errors' => [['SSH', 'Permission denied (publickey)']],
        ],
        [
            'n8n_id' => 'report06',
            'name' => 'Relatório de vendas no Slack',
            'every_minutes' => 360,
            'error_rate' => 0.1,
            'duration' => [3000, 12000],
            'errors' => [['Slack', 'channel_not_found']],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Workflow::query()->exists()) {
            $this->command?->warn('Demo data skipped: the database already has workflows.');

            return;
        }

        DB::transaction(fn () => $this->seedWorkflows());
    }

    /**
     * Uses plain inserts (no factories) so it also runs in production images without Faker.
     */
    private function seedWorkflows(): void
    {
        mt_srand(42);

        $now = now()->startOfMinute();
        $start = $now->copy()->subDays(7);
        $executionId = 10_000;

        foreach (self::Workflows as $definition) {
            $workflow = Workflow::query()->updateOrCreate(
                ['n8n_id' => $definition['n8n_id']],
                ['name' => $definition['name']],
            );

            $rows = [];
            $failingNow = $definition['failing_now'] ?? 0;
            $lastRunAt = null;

            for ($at = $start->copy(); $at->lessThanOrEqualTo($now); $at->addMinutes($definition['every_minutes'])) {
                $finishedAt = $at->copy()->subSeconds(mt_rand(0, 50));
                $isRecentRun = $at->greaterThan($now->copy()->subMinutes($definition['every_minutes'] * $failingNow));
                $failed = $isRecentRun || mt_rand() / mt_getrandmax() < $definition['error_rate'];

                $rows[] = $this->executionRow($workflow, $definition, ++$executionId, $finishedAt, $failed);
                $lastRunAt = $finishedAt;
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                Execution::query()->insert($chunk);
            }

            $workflow->update(['last_execution_at' => $lastRunAt]);

            if ($failingNow > 0) {
                $this->openAlertFor($workflow, $failingNow);
            }
        }
    }

    /**
     * @param  array{duration: array{int, int}, errors: list<array{string, string}>}  $definition
     * @return array<string, mixed>
     */
    private function executionRow(Workflow $workflow, array $definition, int $executionId, Carbon $finishedAt, bool $failed): array
    {
        [$minDuration, $maxDuration] = $definition['duration'];
        $durationMs = mt_rand($minDuration, $maxDuration);
        [$errorNode, $errorMessage] = $definition['errors'][array_rand($definition['errors'])];

        return [
            'workflow_id' => $workflow->id,
            'n8n_execution_id' => (string) $executionId,
            'status' => ($failed ? ExecutionStatus::Error : ExecutionStatus::Success)->value,
            'mode' => 'trigger',
            'started_at' => $finishedAt->copy()->subMilliseconds($durationMs),
            'finished_at' => $finishedAt,
            'duration_ms' => $durationMs,
            'error_message' => $failed ? $errorMessage : null,
            'error_node' => $failed ? $errorNode : null,
            'payload' => json_encode($failed
                ? ['retry' => mt_rand(0, 2), 'node' => $errorNode]
                : ['itens_processados' => mt_rand(1, 250), 'origem' => 'demo']),
            'created_at' => $finishedAt,
            'updated_at' => $finishedAt,
        ];
    }

    private function openAlertFor(Workflow $workflow, int $failures): void
    {
        $recentFailures = $workflow->executions()->latest('finished_at')->limit($failures)->get();

        Alert::query()->create([
            'workflow_id' => $workflow->id,
            'status' => AlertStatus::Open,
            'failure_count' => $failures,
            'last_error_message' => $recentFailures->first()->error_message,
            'first_failed_at' => $recentFailures->last()->finished_at,
            'last_failed_at' => $recentFailures->first()->finished_at,
            'notified_at' => $recentFailures->last()->finished_at,
        ]);

        Alert::query()->create([
            'workflow_id' => $workflow->id,
            'status' => AlertStatus::Resolved,
            'failure_count' => 2,
            'last_error_message' => 'Request failed with status code 500',
            'first_failed_at' => now()->subDays(3),
            'last_failed_at' => now()->subDays(3)->addHour(),
            'resolved_at' => now()->subDays(3)->addHours(2),
            'resolved_by' => 'auto',
        ]);
    }
}

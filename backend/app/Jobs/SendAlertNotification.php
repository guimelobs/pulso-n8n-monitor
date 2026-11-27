<?php

namespace App\Jobs;

use App\Http\Resources\AlertResource;
use App\Models\Alert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendAlertNotification implements ShouldQueue
{
    use Queueable;

    public const string Opened = 'opened';

    public const string Recovered = 'recovered';

    public int $tries = 3;

    /**
     * @param  self::Opened|self::Recovered  $event
     */
    public function __construct(public Alert $alert, public string $event) {}

    /**
     * POST the alert to the configured webhook.
     *
     * The body carries "text" (Slack / Google Chat) and "content" (Discord) so the
     * same URL works with the most common chat tools, plus the full alert for n8n.
     */
    public function handle(): void
    {
        $webhookUrl = config('monitor.alerts.webhook_url');

        if (blank($webhookUrl)) {
            return;
        }

        $this->alert->loadMissing('workflow');

        $message = $this->message();

        Http::timeout(5)
            ->retry(2, 250, throw: false)
            ->post($webhookUrl, [
                'text' => $message,
                'content' => $message,
                'event' => $this->event,
                'alert' => (new AlertResource($this->alert))->resolve(),
            ])
            ->throw();
    }

    private function message(): string
    {
        $workflowName = $this->alert->workflow->name;

        if ($this->event === self::Recovered) {
            return "✅ Workflow \"{$workflowName}\" voltou a funcionar após {$this->alert->failure_count} falha(s).";
        }

        return "🚨 Workflow \"{$workflowName}\" falhou {$this->alert->failure_count}x seguidas: {$this->alert->last_error_message}";
    }
}

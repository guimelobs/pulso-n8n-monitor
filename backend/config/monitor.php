<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Webhook token
    |--------------------------------------------------------------------------
    |
    | Shared secret that n8n must send in the "X-Monitor-Token" header when
    | reporting executions. Requests without a matching token are rejected.
    |
    */

    'token' => env('MONITOR_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Alerting
    |--------------------------------------------------------------------------
    |
    | A workflow alert is opened on the first failure and resolved by the next
    | successful execution. Once an open alert reaches "failure_threshold"
    | consecutive failures, a message is POSTed to "webhook_url" (Slack,
    | Discord, Google Chat or another n8n webhook all accept it).
    |
    */

    'alerts' => [
        'failure_threshold' => (int) env('MONITOR_ALERT_THRESHOLD', 1),
        'webhook_url' => env('MONITOR_ALERT_WEBHOOK_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | Executions older than this many days are removed by "monitor:prune".
    |
    */

    'retention_days' => (int) env('MONITOR_RETENTION_DAYS', 30),

];

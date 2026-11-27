<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMonitorToken
{
    /**
     * Reject webhook calls that do not carry the shared monitor token.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('monitor.token');

        if ($expectedToken === '') {
            abort(503, 'MONITOR_TOKEN is not configured.');
        }

        $providedToken = (string) $request->header('X-Monitor-Token', '');

        if (! hash_equals($expectedToken, $providedToken)) {
            abort(401, 'Invalid monitor token.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSystemStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $systemEnabled = config('app.system_enabled', env('SYSTEM_ENABLED', true));

        // التحقق إذا كان النظام متوقفاً (false أو 'false' أو 0 أو '0')
        if (filter_var($systemEnabled, FILTER_VALIDATE_BOOLEAN) === false) {
            return response()->view('errors.subscription-expired', [], 503);
        }

        return $next($request);
    }
}

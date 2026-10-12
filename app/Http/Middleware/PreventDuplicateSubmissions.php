<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateSubmissions
{
    /**
     * Handle an incoming request and prevent rapid duplicate form submissions.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only inspect state-altering requests
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return $next($request);
        }

        // Exclude Livewire requests (Livewire manages its own checksums and tokens)
        if ($request->hasHeader('X-Livewire') || str_starts_with($request->path(), 'livewire/')) {
            return $next($request);
        }

        // Exclude benign background actions
        if ($request->is('user/theme', 'login', 'logout')) {
            return $next($request);
        }

        $userKey = $request->user()?->id ?? $request->ip();
        $payload = $request->except(['_token', '_method']);

        // Generate an atomic signature for this user, endpoint, and payload
        $signature = md5($userKey . '|' . $request->method() . '|' . $request->path() . '|' . serialize($payload));
        $lockKey = 'submit_lock_' . $signature;

        // Attempt to acquire a 2-second lock (Cache::add is atomic)
        if (!Cache::add($lockKey, true, 2)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'تم استلام هذا الطلب بالفعل، يرجى الانتظار لتجنب التكرار.'
                ], 429);
            }

            return back()->with('error', 'تم استلام هذا الطلب بالفعل، يرجى الانتظار لمنع تكرار العملية.');
        }

        return $next($request);
    }
}

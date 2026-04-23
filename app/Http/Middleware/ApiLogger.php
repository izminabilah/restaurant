<?php

namespace App\Http\Middleware;

use App\Models\Apilog;
use Closure;
use Illuminate\Http\Request;

class ApiLogger
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        $response  = $next($request);
        $endTime   = microtime(true);

            Apilog::create([
                'method'        => $request->method(),
                'url'           => $request->fullUrl(),
                'ip_address'    => $request->ip(),
                'headers'       => $request->headers->all(),
                'request_body'  => $this->sanitizeBody($request->all()),
                'response_body' => $this->getResponseBody($response),
                'status_code'   => $response->getStatusCode(),
                'user_agent'    => $request->userAgent(),
                'user_id'       => auth()->id(),
                'response_time' => round(($endTime - $startTime) * 1000, 2),
            ]);

        return $response;
    }

    private function sanitizeBody(array $body): array
    {
        return array_diff_key($body, array_flip(['password', 'password_confirmation', 'token']));
    }

    private function getResponseBody($response): ?array
    {
        try {
            return json_decode($response->getContent(), true);
        } catch (\Exception $e) {
            return null;
        }
    }
}

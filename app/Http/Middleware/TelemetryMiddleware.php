<?php

namespace App\Http\Middleware;

use App\Support\PrometheusStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TelemetryMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/metrics')) {
            return $next($request);
        }

        $start = microtime(true);

        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        $payload = $request->getContent();
        $payloadSize = strlen($payload ?? '');

        $statusCode = 500;
        $responseSize = null;
        $response = null;
        $exceptionClass = null;

        try {
            $response = $next($request);

            $statusCode = $response->getStatusCode();

            $content = method_exists($response, 'getContent') ? $response->getContent() : null;
            $responseSize = is_string($content) ? strlen($content) : null;

            $response->headers->set('X-Request-Id', $requestId);

            return $response;
        } catch (\Throwable $e) {
            $exceptionClass = get_class($e);
            throw $e;
        } finally {
            $latencyMs = (microtime(true) - $start) * 1000;
            $latencySeconds = $latencyMs / 1000.0;

            $errorCategory = $request->attributes->get('error_category');

            if (!$errorCategory) {
                if ($latencyMs > (int) env('TIMEOUT_THRESHOLD_MS', 4000)) {
                    $errorCategory = 'TIMEOUT_ERROR';
                } elseif ($statusCode >= 500) {
                    $errorCategory = 'SYSTEM_ERROR';
                } else {
                    $errorCategory = null;
                }
            }

            $severity = ($statusCode >= 400 || $errorCategory) ? 'error' : 'info';

            $path = '/' . ltrim($request->path(), '/');

            Log::channel('aiops')->info('telemetry', [
                'timestamp' => now()->toIso8601String(),
                'request_id' => $requestId,
                'method' => $request->getMethod(),
                'path' => $path,
                'query' => $request->getQueryString(),
                'status_code' => $statusCode,
                'latency_ms' => round($latencyMs, 2),
                'error_category' => $errorCategory,
                'exception_class' => $exceptionClass,
                'client_ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'payload_size_bytes' => $payloadSize,
                'response_size_bytes' => $responseSize,
                'route_name' => optional($request->route())->getName() ?? 'unknown',
                'severity' => $severity,
                'build_version' => env('BUILD_VERSION', '1.0.0'),
                'host' => gethostname(),
            ]);

            $labels = [
                'method' => $request->getMethod(),
                'path' => $path,
                'status' => (string) $statusCode,
            ];

            PrometheusStore::incrementCounter('http_requests_total', $labels, 1);

            if ($errorCategory) {
                PrometheusStore::incrementCounter('http_errors_total', [
                    'method' => $request->getMethod(),
                    'path' => $path,
                    'error_category' => $errorCategory,
                ], 1);
            }

            PrometheusStore::observeHistogram(
                'http_request_duration_seconds',
                [
                    'method' => $request->getMethod(),
                    'path' => $path,
                ],
                $latencySeconds,
                [0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10]
            );
        }
    }
}
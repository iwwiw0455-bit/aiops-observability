<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PrometheusClient
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.prometheus.base_url', 'http://localhost:9090');
    }

    public function instantQuery(string $query): array
    {
        $response = Http::timeout(10)->get($this->baseUrl . '/api/v1/query', [
            'query' => $query,
        ]);

        if (!$response->successful()) {
            throw new \Exception('Prometheus query failed: ' . $response->body());
        }

        $data = $response->json();

        if (($data['status'] ?? null) !== 'success') {
            throw new \Exception('Prometheus returned non-success response');
        }

        return $data['data']['result'] ?? [];
    }

    public function getRequestRate(): array
    {
        return $this->instantQuery(
            'sum(rate(http_requests_total[2m])) by (path)'
        );
    }

    public function getErrorRate(): array
    {
        return $this->instantQuery(
            'sum(rate(http_requests_total{status=~"4..|5.."}[2m])) by (path) / sum(rate(http_requests_total[2m])) by (path)'
        );
    }

    public function getLatencyP95(): array
    {
        return $this->instantQuery(
            'histogram_quantile(0.95, sum(rate(http_request_duration_seconds_bucket[2m])) by (path, le))'
        );
    }

    public function getErrorCategoryCounters(): array
    {
        return $this->instantQuery(
            'sum(rate(http_errors_total[2m])) by (path, error_category)'
        );
    }

    public function getAnomalyWindow(): array
    {
        return $this->instantQuery('anomaly_window');
    }

    public function normalizeVectorResult(array $results, string $label = 'path'): array
    {
        $normalized = [];

        foreach ($results as $item) {
            $key = $item['metric'][$label] ?? 'unknown';
            $value = (float)($item['value'][1] ?? 0);

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    public function normalizeErrorCategoryResult(array $results): array
    {
        $normalized = [];

        foreach ($results as $item) {
            $path = $item['metric']['path'] ?? 'unknown';
            $category = $item['metric']['error_category'] ?? 'unknown';
            $value = (float)($item['value'][1] ?? 0);

            if (!isset($normalized[$path])) {
                $normalized[$path] = [];
            }

            $normalized[$path][$category] = $value;
        }

        return $normalized;
    }
}
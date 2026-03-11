<?php

namespace App\Support;

class PrometheusStore
{
    private static function filePath(): string
    {
        return storage_path('app/prometheus_metrics.json');
    }

    public static function load(): array
    {
        $file = self::filePath();

        if (!file_exists($file)) {
            return [
                'counters' => [],
                'histograms' => [],
            ];
        }

        $content = file_get_contents($file);
        $data = json_decode($content, true);

        if (!is_array($data)) {
            return [
                'counters' => [],
                'histograms' => [],
            ];
        }

        $data['counters'] = $data['counters'] ?? [];
        $data['histograms'] = $data['histograms'] ?? [];

        return $data;
    }

    public static function save(array $data): void
    {
        $dir = dirname(self::filePath());

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents(self::filePath(), json_encode($data, JSON_PRETTY_PRINT));
    }

    public static function incrementCounter(string $name, array $labels, float $value = 1): void
    {
        $data = self::load();
        $key = self::buildKey($name, $labels);

        if (!isset($data['counters'][$key])) {
            $data['counters'][$key] = [
                'name' => $name,
                'labels' => $labels,
                'value' => 0,
            ];
        }

        $data['counters'][$key]['value'] += $value;

        self::save($data);
    }

    public static function observeHistogram(string $name, array $labels, float $value, array $buckets): void
    {
        $data = self::load();
        $key = self::buildKey($name, $labels);

        if (!isset($data['histograms'][$key])) {
            $bucketMap = [];

            foreach ($buckets as $bucket) {
                $bucketMap[(string) $bucket] = 0;
            }

            $bucketMap['+Inf'] = 0;

            $data['histograms'][$key] = [
                'name' => $name,
                'labels' => $labels,
                'buckets' => $bucketMap,
                'sum' => 0,
                'count' => 0,
            ];
        }

        foreach ($buckets as $bucket) {
            if ($value <= $bucket) {
                $data['histograms'][$key]['buckets'][(string) $bucket] += 1;
            }
        }

        $data['histograms'][$key]['buckets']['+Inf'] += 1;
        $data['histograms'][$key]['sum'] += $value;
        $data['histograms'][$key]['count'] += 1;

        self::save($data);
    }

    public static function renderPrometheus(): string
    {
        $data = self::load();
        $lines = [];

        $lines[] = '# HELP http_requests_total Total HTTP requests';
        $lines[] = '# TYPE http_requests_total counter';

        foreach ($data['counters'] as $counter) {
            if ($counter['name'] !== 'http_requests_total') {
                continue;
            }

            $lines[] = self::metricLine(
                'http_requests_total',
                $counter['labels'],
                $counter['value']
            );
        }

        $lines[] = '# HELP http_errors_total Total HTTP errors by category';
        $lines[] = '# TYPE http_errors_total counter';

        foreach ($data['counters'] as $counter) {
            if ($counter['name'] !== 'http_errors_total') {
                continue;
            }

            $lines[] = self::metricLine(
                'http_errors_total',
                $counter['labels'],
                $counter['value']
            );
        }

        $lines[] = '# HELP anomaly_window Ground-truth anomaly window marker';
        $lines[] = '# TYPE anomaly_window gauge';

        foreach ($data['counters'] as $counter) {
            if ($counter['name'] !== 'anomaly_window') {
                continue;
            }

            $lines[] = self::metricLine(
                'anomaly_window',
                $counter['labels'],
                $counter['value']
            );
        }

        $lines[] = '# HELP http_request_duration_seconds HTTP request duration histogram';
        $lines[] = '# TYPE http_request_duration_seconds histogram';

        foreach ($data['histograms'] as $histogram) {
            if ($histogram['name'] !== 'http_request_duration_seconds') {
                continue;
            }

            foreach ($histogram['buckets'] as $le => $count) {
                $labels = array_merge($histogram['labels'], ['le' => $le]);
                $lines[] = self::metricLine('http_request_duration_seconds_bucket', $labels, $count);
            }

            $lines[] = self::metricLine(
                'http_request_duration_seconds_sum',
                $histogram['labels'],
                $histogram['sum']
            );

            $lines[] = self::metricLine(
                'http_request_duration_seconds_count',
                $histogram['labels'],
                $histogram['count']
            );
        }

        return implode("\n", $lines) . "\n";
    }

    private static function buildKey(string $name, array $labels): string
    {
        ksort($labels);
        return $name . '|' . json_encode($labels);
    }

    private static function metricLine(string $name, array $labels, float|int $value): string
    {
        ksort($labels);

        $parts = [];
        foreach ($labels as $key => $labelValue) {
            $escaped = addslashes((string) $labelValue);
            $parts[] = $key . '="' . $escaped . '"';
        }

        return $name . '{' . implode(',', $parts) . '} ' . $value;
    }
}
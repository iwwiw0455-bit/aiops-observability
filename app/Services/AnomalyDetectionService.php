<?php

namespace App\Services;

class AnomalyDetectionService
{
    public function detect(
        array $current,
        array $baselines,
        array $history,
        BaselineStore $baselineStore
    ): array {
        $signals = [];

        foreach ($current as $endpoint => $values) {
            if (!$baselineStore->hasEnoughHistory($history, $endpoint)) {
                continue;
            }

            $baseline = $baselines[$endpoint] ?? [
                'latency' => 0,
                'request_rate' => 0,
                'error_rate' => 0,
            ];

            $endpointSignals = [];

            if (
                ($baseline['latency'] ?? 0) > 0 &&
                ($values['latency'] ?? 0) > 3 * $baseline['latency']
            ) {
                $endpointSignals[] = [
                    'type' => 'LATENCY_ANOMALY',
                    'baseline' => $baseline['latency'],
                    'observed' => $values['latency'],
                ];
            }

            if (
                ($values['error_rate'] ?? 0) > 0.10 ||
                (
                    ($baseline['error_rate'] ?? 0) > 0 &&
                    ($values['error_rate'] ?? 0) > 2 * $baseline['error_rate']
                )
            ) {
                $endpointSignals[] = [
                    'type' => 'ERROR_RATE_ANOMALY',
                    'baseline' => $baseline['error_rate'],
                    'observed' => $values['error_rate'],
                ];
            }

            if (
                ($baseline['request_rate'] ?? 0) > 0 &&
                ($values['request_rate'] ?? 0) > 2 * $baseline['request_rate']
            ) {
                $endpointSignals[] = [
                    'type' => 'TRAFFIC_ANOMALY',
                    'baseline' => $baseline['request_rate'],
                    'observed' => $values['request_rate'],
                ];
            }

            if (!empty($endpointSignals)) {
                $signals[$endpoint] = $endpointSignals;
            }
        }

        return $signals;
    }
}
<?php

namespace App\Services;

class BaselineStore
{
    protected int $windowSize = 15;

    public function updateHistory(array &$history, array $currentMetrics): void
    {
        foreach ($currentMetrics as $endpoint => $signals) {
            $history[$endpoint] ??= [
                'latency' => [],
                'request_rate' => [],
                'error_rate' => [],
            ];

            foreach (['latency', 'request_rate', 'error_rate'] as $signal) {
                $history[$endpoint][$signal][] = $signals[$signal] ?? 0;

                if (count($history[$endpoint][$signal]) > $this->windowSize) {
                    array_shift($history[$endpoint][$signal]);
                }
            }
        }
    }

    public function computeBaselines(array $history): array
    {
        $baselines = [];

        foreach ($history as $endpoint => $signals) {
            $baselines[$endpoint] = [
                'latency' => $this->avg($signals['latency'] ?? []),
                'request_rate' => $this->avg($signals['request_rate'] ?? []),
                'error_rate' => $this->avg($signals['error_rate'] ?? []),
            ];
        }

        return $baselines;
    }

    public function hasEnoughHistory(array $history, string $endpoint): bool
    {
        if (!isset($history[$endpoint])) {
            return false;
        }

        return count($history[$endpoint]['latency'] ?? []) >= 5
            && count($history[$endpoint]['request_rate'] ?? []) >= 5
            && count($history[$endpoint]['error_rate'] ?? []) >= 5;
    }

    protected function avg(array $values): float
    {
        if (count($values) === 0) {
            return 0.0;
        }

        return array_sum($values) / count($values);
    }
}
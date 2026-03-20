<?php

namespace App\Services;

use Illuminate\Support\Str;

class IncidentStore
{
    public function correlate(array $anomalies, array $current, array $baselines): array
    {
        if (empty($anomalies)) {
            return [];
        }

        $incidents = [];
        $multiEndpointErrors = [];
        $multiEndpointTraffic = [];

        foreach ($anomalies as $endpoint => $signals) {
            $types = array_column($signals, 'type');

            if (in_array('ERROR_RATE_ANOMALY', $types, true)) {
                $multiEndpointErrors[] = $endpoint;
            }

            if (in_array('TRAFFIC_ANOMALY', $types, true)) {
                $multiEndpointTraffic[] = $endpoint;
            }

            $incidentType = null;

            if (
                in_array('LATENCY_ANOMALY', $types, true) &&
                in_array('ERROR_RATE_ANOMALY', $types, true)
            ) {
                $incidentType = 'SERVICE_DEGRADATION';
            } elseif (in_array('LATENCY_ANOMALY', $types, true)) {
                $incidentType = 'LATENCY_SPIKE';
            } elseif (in_array('ERROR_RATE_ANOMALY', $types, true)) {
                $incidentType = 'LOCALIZED_ENDPOINT_FAILURE';
            } elseif (in_array('TRAFFIC_ANOMALY', $types, true)) {
                $incidentType = 'TRAFFIC_SURGE';
            }

            if ($incidentType) {
                $incidents[] = $this->buildIncident(
                    $incidentType,
                    [$endpoint],
                    $signals,
                    $current,
                    $baselines
                );
            }
        }

        if (count($multiEndpointErrors) >= 2) {
            $incidents[] = $this->buildIncident(
                'ERROR_STORM',
                $multiEndpointErrors,
                [],
                $current,
                $baselines
            );
        }

        if (count($multiEndpointTraffic) >= 2) {
            $incidents[] = $this->buildIncident(
                'TRAFFIC_SURGE',
                $multiEndpointTraffic,
                [],
                $current,
                $baselines
            );
        }

        return $this->deduplicateIncidentTypes($incidents);
    }

    protected function buildIncident(
        string $type,
        array $endpoints,
        array $signals,
        array $current,
        array $baselines
    ): array {
        $severity = match ($type) {
            'ERROR_STORM', 'LOCALIZED_ENDPOINT_FAILURE' => 'high',
            'SERVICE_DEGRADATION' => 'medium',
            'LATENCY_SPIKE', 'TRAFFIC_SURGE' => 'medium',
            default => 'low',
        };

        return [
            'incident_id' => (string) Str::uuid(),
            'incident_type' => $type,
            'severity' => $severity,
            'status' => 'open',
            'detected_at' => now()->toISOString(),
            'affected_service' => 'laravel-aiops-service',
            'affected_endpoints' => $endpoints,
            'triggering_signals' => $signals,
            'baseline_values' => collect($endpoints)
                ->mapWithKeys(fn ($ep) => [$ep => $baselines[$ep] ?? []])
                ->toArray(),
            'observed_values' => collect($endpoints)
                ->mapWithKeys(fn ($ep) => [$ep => $current[$ep] ?? []])
                ->toArray(),
            'summary' => $this->buildSummary($type, $endpoints),
        ];
    }

    protected function buildSummary(string $type, array $endpoints): string
    {
        return $type . ' detected on ' . implode(', ', $endpoints);
    }

    protected function deduplicateIncidentTypes(array $incidents): array
    {
        $seen = [];
        $result = [];

        foreach ($incidents as $incident) {
            $key = $incident['incident_type'] . '|' . implode(',', $incident['affected_endpoints']);

            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $incident;
            }
        }

        return $result;
    }

    public function appendIncidents(array $newIncidents, AIOpsStorageService $storage): void
    {
        if (empty($newIncidents)) {
            return;
        }

        $existing = $storage->readJson('incidents.json', []);
        $existing = array_merge($existing, $newIncidents);
        $storage->writeJson('incidents.json', $existing);
    }
}
<?php

namespace App\Services;

class AlertService
{
    public function sendAlerts(array $incidents, AIOpsStorageService $storage): void
    {
        if (empty($incidents)) {
            return;
        }

        $sent = $storage->readJson('alerts_sent.json', []);

        foreach ($incidents as $incident) {
            $fingerprint = $this->makeFingerprint($incident);

            if (isset($sent[$fingerprint])) {
                continue;
            }

            $alert = [
                'incident_id' => $incident['incident_id'],
                'incident_type' => $incident['incident_type'],
                'severity' => $incident['severity'],
                'timestamp' => $incident['detected_at'],
                'summary' => $incident['summary'],
            ];

            echo PHP_EOL . '=== ALERT ===' . PHP_EOL;
            echo json_encode($alert, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

            $sent[$fingerprint] = [
                'incident_id' => $incident['incident_id'],
                'alerted_at' => $incident['detected_at'],
            ];
        }

        $storage->writeJson('alerts_sent.json', $sent);
    }

    protected function makeFingerprint(array $incident): string
    {
        return $incident['incident_type'] . '|' . implode(',', $incident['affected_endpoints']);
    }
}
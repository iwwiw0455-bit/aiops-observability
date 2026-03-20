<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PrometheusClient;
use App\Services\BaselineStore;
use App\Services\AnomalyDetectionService;
use App\Services\IncidentStore;
use App\Services\AlertService;
use App\Services\AIOpsStorageService;

class AIOpsDetectCommand extends Command
{
    protected $signature = 'aiops:detect';
    protected $description = 'Continuously analyze Prometheus metrics and detect anomalies';

    public function handle(
        PrometheusClient $prometheus,
        BaselineStore $baselineStore,
        AnomalyDetectionService $anomalyDetectionService,
        IncidentStore $incidentStore,
        AlertService $alertService,
        AIOpsStorageService $storage
    ) {
        $history = $storage->readJson('history.json', []);

        $this->info('AIOps detection engine started.');

        while (true) {
            try {
                $requestRatesRaw = $prometheus->getRequestRate();
                $errorRatesRaw = $prometheus->getErrorRate();
                $latenciesRaw = $prometheus->getLatencyP95();
                $errorCategoriesRaw = $prometheus->getErrorCategoryCounters();
                $anomalyWindowRaw = $prometheus->getAnomalyWindow();

                $requestRates = $prometheus->normalizeVectorResult($requestRatesRaw, 'path');
                $errorRates = $prometheus->normalizeVectorResult($errorRatesRaw, 'path');
                $latencies = $prometheus->normalizeVectorResult($latenciesRaw, 'path');
                $errorCategories = $prometheus->normalizeErrorCategoryResult($errorCategoriesRaw);

                $anomalyWindow = 0.0;
                if (!empty($anomalyWindowRaw)) {
                    $anomalyWindow = (float)($anomalyWindowRaw[0]['value'][1] ?? 0);
                }

                $paths = array_values(array_unique(array_merge(
                    array_keys($requestRates),
                    array_keys($errorRates),
                    array_keys($latencies),
                    array_keys($errorCategories)
                )));

                $current = [];

                foreach ($paths as $path) {
                    $current[$path] = [
                        'request_rate' => (float)($requestRates[$path] ?? 0),
                        'error_rate' => (float)($errorRates[$path] ?? 0),
                        'latency' => (float)($latencies[$path] ?? 0),
                        'error_categories' => $errorCategories[$path] ?? [],
                    ];
                }

                $this->info('=== CURRENT METRICS ===');
                $this->line(json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                $this->info('=== ANOMALY WINDOW ===');
                $this->line((string) $anomalyWindow);

                $baselineStore->updateHistory($history, $current);
                $storage->writeJson('history.json', $history);

                $baselines = $baselineStore->computeBaselines($history);
                $storage->writeJson('baselines.json', $baselines);

                $this->info('=== BASELINES ===');
                $this->line(json_encode($baselines, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                $anomalies = $anomalyDetectionService->detect(
                    $current,
                    $baselines,
                    $history,
                    $baselineStore
                );

                if (!empty($anomalies)) {
                    $this->warn('=== ANOMALIES DETECTED ===');
                    $this->line(json_encode($anomalies, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                } else {
                    $this->info('No anomalies detected in this cycle.');
                }

                $incidents = $incidentStore->correlate($anomalies, $current, $baselines);

                if (!empty($incidents)) {
                    $this->error('=== INCIDENTS GENERATED ===');
                    $this->line(json_encode($incidents, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                    $incidentStore->appendIncidents($incidents, $storage);
                    $alertService->sendAlerts($incidents, $storage);
                } else {
                    $this->info('No incidents generated in this cycle.');
                }
            } catch (\Throwable $e) {
                $this->error('Detector loop error: ' . $e->getMessage());
            }

            $this->info('Sleeping for 20 seconds...');
            sleep(20);
        }
    }
}
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PrometheusStore;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function index(): Response
    {
        $metrics = PrometheusStore::renderPrometheus();

        return response($metrics, 200)
            ->header('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
    }
}
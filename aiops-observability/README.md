# AIOps Observability - Laravel API

## Overview
This project implements a Laravel-based API for AIOps observability.  
It produces structured ML-ready telemetry logs, request correlation IDs, latency measurements, centralized error categorization, and Prometheus-compatible RED metrics.  
It also includes Prometheus + Grafana integration and a Python traffic generator for controlled anomaly simulation.

---

## Features

### API Endpoints
The API includes the following endpoints:

- `GET /api/normal`  
  Returns a normal fast response.

- `GET /api/slow`  
  Returns a slower response.

- `GET /api/slow?hard=1`  
  Simulates a hard slow request (5–7 seconds) and is classified as `TIMEOUT_ERROR` if latency exceeds the threshold.

- `GET /api/error`  
  Simulates a system error.

- `GET /api/random`  
  Returns randomly varying behavior.

- `GET /api/db`  
  Simulates a successful database query.

- `GET /api/db?fail=1`  
  Simulates a database failure and produces `DATABASE_ERROR`.

- `POST /api/validate`  
  Accepts JSON payload:
  ```json
  {
    "email": "test@example.com",
    "age": 25
  }
import json
import random
import time
from datetime import datetime, timedelta, timezone

import requests

BASE_URL = "http://127.0.0.1:8000/api"
TOTAL_REQUESTS = 400

def post_request(endpoint, method="GET", payload=None):
    try:
        if method == "POST":
            requests.post(f"{BASE_URL}{endpoint}", json=payload, timeout=10)
        else:
            requests.get(f"{BASE_URL}{endpoint}", timeout=10)
    except Exception:
        pass

def choose_request(anomaly=False):
    if anomaly:
        choices = [
            ("/normal", "GET", None, 0.45),
            ("/slow", "GET", None, 0.15),
            ("/slow?hard=1", "GET", None, 0.30),
            ("/error", "GET", None, 0.05),
            ("/db?fail=1", "GET", None, 0.03),
            ("/validate", "POST", {"email": "bad", "age": 10}, 0.02),
        ]
    else:
        choices = [
            ("/normal", "GET", None, 0.70),
            ("/slow", "GET", None, 0.15),
            ("/slow?hard=1", "GET", None, 0.05),
            ("/error", "GET", None, 0.05),
            ("/db", "GET", None, 0.02),
            ("/db?fail=1", "GET", None, 0.01),
            ("/validate", "POST", {"email": "bad", "age": 10}, 0.01),
            ("/validate", "POST", {"email": "test@example.com", "age": 25}, 0.01),
        ]

    r = random.random()
    cumulative = 0
    for endpoint, method, payload, weight in choices:
        cumulative += weight
        if r <= cumulative:
            return endpoint, method, payload
    return "/normal", "GET", None

def main():
    start = datetime.now(timezone.utc)
    anomaly_start = start + timedelta(seconds=60)
    anomaly_end = anomaly_start + timedelta(seconds=120)

    ground_truth = {
        "anomaly_start_iso": anomaly_start.isoformat(),
        "anomaly_end_iso": anomaly_end.isoformat(),
        "anomaly_type": "latency_spike",
        "expected_behavior": "Increased /api/slow?hard=1 requests causing latency spike and TIMEOUT_ERROR growth."
    }

    with open("ground_truth.json", "w", encoding="utf-8") as f:
        json.dump(ground_truth, f, indent=2)

    print("Started traffic generation...")
    print("Ground truth written to ground_truth.json")

    for i in range(TOTAL_REQUESTS):
        now = datetime.now(timezone.utc)
        anomaly = anomaly_start <= now < anomaly_end
        endpoint, method, payload = choose_request(anomaly=anomaly)
        post_request(endpoint, method, payload)

        if (i + 1) % 25 == 0:
            print(f"Sent {i + 1}/{TOTAL_REQUESTS} requests")

        time.sleep(0.05)

    print("Traffic generation finished.")

if __name__ == "__main__":
    main()
import json

input_path = "storage/logs/aiops.log"
output_path = "logs.json"

records = []

with open(input_path, "r", encoding="utf-8", errors="ignore") as f:
    for line in f:
        if "telemetry " in line and "{" in line:
            try:
                json_part = line.split("telemetry ", 1)[1].strip()
                record = json.loads(json_part)
                records.append(record)
            except Exception:
                pass

with open(output_path, "w", encoding="utf-8") as f:
    json.dump(records, f, indent=2)

print(f"Exported {len(records)} records to {output_path}")
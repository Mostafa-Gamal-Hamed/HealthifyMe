"""Summarize ZAP JSON received on stdin; no request details or arbitrary file access."""
import collections
import json
import sys

LABELS = ["Informational", "Low", "Medium", "High"]

def summarize(data):
    counts = collections.Counter()
    for site in data.get("site", []):
        for alert in site.get("alerts", []):
            rule = str(alert.get("pluginid", ""))
            risk = str(alert.get("riskcode", ""))
            if not (rule.isascii() and rule.isdigit() and len(rule) <= 10 and risk in ("0", "1", "2", "3")):
                continue
            try:
                count = int(alert.get("count", len(alert.get("instances", []))))
            except (TypeError, ValueError):
                count = 1
            counts[(int(risk), int(rule))] += max(1, count)
    return counts

def main():
    try:
        data = json.load(sys.stdin)
        if not isinstance(data, dict) or not isinstance(data.get("site"), list):
            raise ValueError("Invalid report structure")
        counts = summarize(data)
    except (TypeError, ValueError, AttributeError):
        print("ZAP summary unavailable: invalid JSON report.")
        return 1
    print("ZAP sanitized rule summary (no URLs, payloads or credentials):")
    for (risk, rule), count in sorted(counts.items(), reverse=True):
        print(f"{LABELS[risk]} | Rule {rule} | Instances {count}")
    print(f"Total distinct risk/rule pairs: {len(counts)}")
    return 0

if __name__ == "__main__":
    sys.exit(main())

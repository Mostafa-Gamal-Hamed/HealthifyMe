"""Emit only numeric rule IDs, severity and counts; never raw URLs or evidence."""
import collections
import json
import pathlib
import sys

report = pathlib.Path(sys.argv[1])
if sys.argv[1] != "-" and not report.is_file():
    print("ZAP summary unavailable: scan did not produce a JSON report.")
    sys.exit(1)
data = json.load(sys.stdin) if sys.argv[1] == "-" else json.loads(report.read_text(encoding="utf-8"))
counts = collections.Counter()
for site in data.get("site", []):
    for alert in site.get("alerts", []):
        rule = str(alert.get("pluginid", ""))
        risk = str(alert.get("riskcode", ""))
        if rule.isascii() and rule.isdigit() and risk in ("0", "1", "2", "3"):
            try:
                count = int(alert.get("count", len(alert.get("instances", []))))
            except (TypeError, ValueError):
                count = 1
            counts[(int(risk), int(rule))] += max(1, count)
labels = ["Informational", "Low", "Medium", "High"]
print("ZAP sanitized rule summary (no URLs, payloads or credentials):")
for (risk, rule), count in sorted(counts.items(), reverse=True):
    print(f"{labels[risk]} | Rule {rule} | Instances {count}")
print(f"Total distinct risk/rule pairs: {len(counts)}")

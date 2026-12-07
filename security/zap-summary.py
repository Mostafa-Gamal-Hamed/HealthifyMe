"""Summarize ZAP JSON received on stdin; no request details or arbitrary file access."""
import collections
import json
import sys
from urllib.parse import urlsplit

LABELS = ["Informational", "Low", "Medium", "High"]
# Fixed public asset identifiers; never print attacker-controlled paths or evidence.
KNOWN_ASSETS = frozenset({
    "/js/jquery.validate.js", "/js/jquery.validate.min.js",
    "/js/jQuery.js", "/js/bootstrap.bundle.min.js", "/js/owl.carousel.min.js",
    "/js/sweetAlert.js", "/js/fontawesome.min.js",
    "/admin/js/Featherlight.js", "/admin/js/chart.js", "/admin/js/tinymce.min.js",
    "/admin/lib/chart/chart.min.js",
    "/admin/lib/tempusdominus/js/moment.min.js",
    "/admin/lib/tempusdominus/js/moment-timezone.min.js",
})

def affected_libraries(data):
    assets = set()
    for site in data.get("site", []):
        for alert in site.get("alerts", []):
            if str(alert.get("pluginid")) != "10003":
                continue
            for instance in alert.get("instances", []):
                uri = instance.get("uri", "")
                if not isinstance(uri, str):
                    continue
                try:
                    parsed = urlsplit(uri)
                except ValueError:
                    continue
                if parsed.netloc == "127.0.0.1:8000" and parsed.scheme == "http" and parsed.path in KNOWN_ASSETS:
                    assets.add(parsed.path)
    return sorted(assets)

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
        libraries = affected_libraries(data)
    except (TypeError, ValueError, AttributeError):
        print("ZAP summary unavailable: invalid JSON report.")
        return 1
    print("ZAP sanitized rule summary (no URLs, payloads or credentials):")
    for (risk, rule), count in sorted(counts.items(), reverse=True):
        print(f"{LABELS[risk]} | Rule {rule} | Instances {count}")
    for asset in libraries:
        print(f"Vulnerable library candidate: {asset}")
    print(f"Total distinct risk/rule pairs: {len(counts)}")
    return 0

if __name__ == "__main__":
    sys.exit(main())

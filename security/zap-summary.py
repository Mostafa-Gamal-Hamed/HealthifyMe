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

# Only emit fixed categories, never a complete request path, query or payload.
TRAVERSAL_AREAS = {
    "dashboard": "dashboard", "profile": "profile", "login": "authentication",
    "register": "authentication", "logout": "authentication", "email": "authentication",
    "contact": "contact", "sendMessage": "contact", "store": "newsletter",
    "foods": "food", "food": "food", "healthy-recipes": "recipes",
    "healthy-recipe": "recipes", "blogs": "blog", "blog": "blog",
    "allDiets": "diet", "showDiet": "diet", "home": "home",
    "js": "static-js", "css": "static-css", "images": "static-images",
    "build": "built-assets", "storage": "public-storage", "admin": "admin",
    "PrivacyPolicy": "legal", "TermsOfService": "legal", "about": "about",
    "ask-for-diet": "diet-request", "change-diet": "diet-request",
}
# Route labels are fixed and contain no user-controlled segments or request values.
PROFILE_ROUTES = {
    "/profile/update": "profile-update",
    "/profile/diet": "profile-diet",
    "/profile/destroy": "profile-delete",
    "/profile/edit": "profile-edit",
}
PROFILE_FIELDS = frozenset({"firstName", "lastName", "age", "weight", "height", "gender", "activity_level", "workout_hours_per_week", "bodyFat", "bodyWater", "target", "diseases", "treatment", "_method"})
TRAVERSAL_PARAMETERS = frozenset({"offset", "search", "id", "type", "category", "file", "path", "image", "email", "name", "subject", "message"})
TRAVERSAL_REFERENCES = frozenset({"6", "6-1", "6-2", "6-3", "6-4", "6-5"})
TRAVERSAL_METHODS = frozenset({"GET", "POST", "PUT", "PATCH", "DELETE", "HEAD", "OPTIONS"})
TRAVERSAL_CONFIDENCE = {"0": "false-positive", "1": "low", "2": "medium", "3": "high", "4": "confirmed"}

def response_status(instance):
    # Only return a valid HTTP status number, never headers or response content.
    header = instance.get("response-header")
    if not isinstance(header, str):
        return "unknown"
    first_line = header.replace("\\r\\n", "\n").replace("\\n", "\n").splitlines()
    parts = first_line[0].split() if first_line else []
    if len(parts) < 2 or not parts[0].startswith("HTTP/"):
        return "unknown"
    status = parts[1]
    return status if len(status) == 3 and status.isascii() and status.isdigit() and 100 <= int(status) <= 599 else "unknown"

def response_kind(instance):
    body = instance.get("response-body")
    if not isinstance(body, str) or not body:
        return "unavailable"
    if all(marker in body for marker in ('name="firstName"', 'name="lastName"', 'name="target"')):
        return "profile-form-markers"
    if 'name="email"' in body and 'name="_token"' in body:
        return "form-markers"
    return "other"

def validation_marker(instance, area, parameter):
    # Only recognize fixed validation-error IDs from the application's own views.
    if area not in ("profile-diet", "profile-update"):
        return "not-applicable"
    if parameter not in PROFILE_FIELDS and parameter != "email":
        return "unknown"
    body = instance.get("response-body")
    if not isinstance(body, str) or not body:
        return "unknown"
    marker = f'id="{area}-{parameter}-error"'
    return "present" if marker in body else "absent"

def traversal_details(data):
    details = collections.Counter()
    for site in data.get("site", []):
        for alert in site.get("alerts", []):
            if str(alert.get("pluginid")) != "6":
                continue
            reference = str(alert.get("alertRef", "6"))
            reference = reference if reference in TRAVERSAL_REFERENCES else "6"
            confidence = TRAVERSAL_CONFIDENCE.get(str(alert.get("confidence")), "unknown")
            for instance in alert.get("instances", []):
                uri = instance.get("uri")
                if not isinstance(uri, str):
                    continue
                try:
                    parsed = urlsplit(uri)
                except ValueError:
                    continue
                if parsed.scheme != "http" or parsed.netloc != "127.0.0.1:8000":
                    continue
                first = parsed.path.lstrip("/").split("/", 1)[0]
                area = TRAVERSAL_AREAS.get(first, "other") if first else "home"
                param = instance.get("param")
                parameter = param if isinstance(param, str) and param in TRAVERSAL_PARAMETERS else "other-or-path"
                if area == "profile":
                    area = PROFILE_ROUTES.get(parsed.path, "profile-other")
                    if isinstance(param, str) and param in PROFILE_FIELDS:
                        parameter = param
                evidence = instance.get("evidence")
                evidence_status = "present" if isinstance(evidence, str) and evidence.strip() else "absent"
                method = instance.get("method")
                method = method if isinstance(method, str) and method in TRAVERSAL_METHODS else "unknown"
                details[(reference, confidence, area, method, parameter, evidence_status, response_status(instance), response_kind(instance), validation_marker(instance, area, parameter))] += 1
    return details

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
        traversal = traversal_details(data)
    except (TypeError, ValueError, AttributeError):
        print("ZAP summary unavailable: invalid JSON report.")
        return 1
    print("ZAP sanitized rule summary (no URLs, payloads or credentials):")
    for (risk, rule), count in sorted(counts.items(), reverse=True):
        print(f"{LABELS[risk]} | Rule {rule} | Instances {count}")
    for asset in libraries:
        print(f"Vulnerable library candidate: {asset}")
    for (reference, confidence, area, method, parameter, evidence_status, status, kind, validation), count in sorted(traversal.items()):
        print(f"Path traversal diagnostic: rule={reference} confidence={confidence} area={area} method={method} parameter={parameter} instances={count} evidence={evidence_status} response_status={status} response_kind={kind} validation_error={validation}")
    print(f"Total distinct risk/rule pairs: {len(counts)}")
    return 0

if __name__ == "__main__":
    sys.exit(main())

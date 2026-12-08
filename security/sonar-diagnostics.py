"""Read only the current PR's Sonar results. Never print the token, issue text or source code."""
import json
import os
import re
import urllib.parse
import urllib.request

PROJECT = "Mostafa-Gamal-Hamed_HealthifyMe"

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

def get(endpoint, params):
    url = "https://sonarcloud.io/api/" + endpoint + "?" + urllib.parse.urlencode(params)
    request = urllib.request.Request(url, headers={"Authorization": "Bearer " + os.environ["SONAR_TOKEN"]})
    try:
        with urllib.request.build_opener(NoRedirect()).open(request, timeout=20) as response:
            return json.load(response)
    except (OSError, ValueError) as error:
        print("Sonar diagnostics unavailable for " + endpoint + " (" + type(error).__name__ + ")")
        return {}

def safe(value):
    value = str(value)
    return value if re.fullmatch(r"[A-Za-z0-9_./:-]{1,250}", value) else "[redacted]"

pr = os.environ.get("PR_NUMBER", "")
if pr.isdigit() and os.environ.get("SONAR_TOKEN"):
    result = get("issues/search", {"componentKeys": PROJECT, "pullRequest": pr, "types": "VULNERABILITY", "resolved": "false", "ps": "100"})
    print("Sonar security rule identifiers:")
    for issue in result.get("issues", []):
        print(safe(issue.get("rule", "")), safe(issue.get("severity", "")), safe(issue.get("component", "")), safe(issue.get("line", "")))
    coverage = get("measures/component_tree", {"component": PROJECT, "pullRequest": pr, "metricKeys": "new_coverage,new_lines_to_cover,new_uncovered_lines,new_conditions_to_cover,new_uncovered_conditions", "strategy": "leaves", "ps": "500"})
    print("Sonar measured new-code coverage:")
    components = coverage.get("components", [])
    print("Returned file components:", len(components))
    for component in components:
        metrics = {}
        for measure in component.get("measures", []):
            period = measure.get("period") or {}
            periods = measure.get("periods") or []
            metrics[measure["metric"]] = period.get("value", measure.get("value", periods[0].get("value", "") if periods else ""))
        if metrics:
            print(safe(component.get("path", component.get("name", ""))), {k: safe(v) for k, v in metrics.items()})
else:
    print("Sonar diagnostics not available for this event.")

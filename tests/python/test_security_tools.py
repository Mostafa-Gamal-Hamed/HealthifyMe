import contextlib
import io
import json
import os
from pathlib import Path
import runpy
import subprocess
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
SECURITY = ROOT / "security"


class ZapSummaryTests(unittest.TestCase):
    def setUp(self):
        self.module = runpy.run_path(str(SECURITY / "zap-summary.py"))

    def test_counts_only_valid_rules_and_never_evidence(self):
        data = {"site": [{"alerts": [
            {"pluginid": "10038", "riskcode": "2", "count": "3", "evidence": "private fixture"},
            {"pluginid": "10038", "riskcode": "2", "count": 2},
            {"pluginid": "90003", "riskcode": "1", "instances": [{}, {}]},
            {"pluginid": "123", "riskcode": "0", "count": "bad"},
            {"pluginid": "456", "riskcode": "3", "count": 0},
            {"pluginid": "invalid", "riskcode": "2"},
            {"pluginid": "789", "riskcode": "5"},
        ]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(data))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        self.assertIn("Medium | Rule 10038 | Instances 5", output.getvalue())
        self.assertIn("Low | Rule 90003 | Instances 2", output.getvalue())
        self.assertIn("Informational | Rule 123 | Instances 1", output.getvalue())
        self.assertIn("High | Rule 456 | Instances 1", output.getvalue())
        self.assertNotIn("private fixture", output.getvalue())
        self.assertNotIn("invalid", output.getvalue())

    def test_library_diagnostics_only_emit_allowlisted_local_asset_names(self):
        fixture = {"site": [{"alerts": [
            {"pluginid": 10003, "riskcode": "3", "instances": [
                {"uri": "http://127.0.0.1:8000/js/jquery.validate.js?token=private-fixture"},
                {"uri": "http://127.0.0.1:8000/private-record"},
                {"uri": "https://example.invalid/js/jQuery.js"},
                {"uri": "https://127.0.0.1:8000/js/jQuery.js"},
                {"uri": "http://[invalid"},
                {"uri": 12345},
            ]},
            {"pluginid": 10021, "riskcode": "1", "instances": [{"uri": "http://127.0.0.1:8000/js/jQuery.js"}]},
        ]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(fixture))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        result = output.getvalue()
        self.assertIn("Vulnerable library candidate: /js/jquery.validate.js", result)
        self.assertNotIn("private-fixture", result)
        self.assertNotIn("private-record", result)
        self.assertNotIn("example.invalid", result)
        self.assertNotIn("/js/jQuery.js", result)

    def test_path_traversal_diagnostics_redact_requests_and_payloads(self):
        fixture = {"site": [{"alerts": [
            {"pluginid": "6", "alertRef": "6-4", "confidence": "2", "riskcode": "3", "instances": [
                {"uri": "http://127.0.0.1:8000/foods/private-fixture?secret=private", "method": "GET", "param": "category", "attack": "private-payload", "evidence": "private-evidence"},
                {"uri": "http://127.0.0.1:8000/foods/other-fixture", "method": "GET", "param": "category"},
                {"uri": "http://127.0.0.1:8000/unknown-private", "method": "untrusted", "param": "private-param"},
                {"uri": "http://127.0.0.1:8000/", "method": "POST"},
                {"uri": "http://127.0.0.1:8000/reset-password/private-fixture", "method": "POST", "param": "password"},
                {"uri": "https://example.invalid/foods/test"},
                {"uri": "https://127.0.0.1:8000/foods/test"},
                {"uri": "http://[invalid"},
                {"uri": 123},
            ]},
            {"pluginid": 6, "alertRef": "private-ref", "confidence": "unknown", "riskcode": "3", "instances": [
                {"uri": "http://127.0.0.1:8000/storage/test", "method": "GET", "param": ["bad"]}
            ]},
        ]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(fixture))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        result = output.getvalue()
        self.assertIn("rule=6-4 confidence=medium area=food method=GET parameter=category instances=1 evidence=present", result)
        self.assertIn("rule=6-4 confidence=medium area=food method=GET parameter=category instances=1 evidence=absent", result)
        self.assertIn("area=other method=unknown parameter=other-or-path", result)
        self.assertIn("area=home method=POST", result)
        self.assertIn("area=other method=POST parameter=other-or-path", result)
        self.assertNotIn("password", result)
        self.assertIn("rule=6 confidence=unknown area=public-storage", result)
        for private in ("private-fixture", "private-payload", "private-evidence", "private-param", "private-ref", "unknown-private", "example.invalid"):
            self.assertNotIn(private, result)

    def test_profile_diagnostics_distinguish_forms_and_evidence_presence(self):
        fixture = {"site": [{"alerts": [{"pluginid": "6", "alertRef": "6-5", "confidence": "1", "riskcode": "3", "instances": [
            {"uri": "http://127.0.0.1:8000/profile/update?private=value", "method": "POST", "param": "firstName", "evidence": ""},
            {"uri": "http://127.0.0.1:8000/profile/diet", "method": "POST", "param": "gender", "evidence": "private fixture evidence"},
            {"uri": "http://127.0.0.1:8000/profile/destroy", "method": "POST", "param": "_method"},
            {"uri": "http://127.0.0.1:8000/profile/private-record", "method": "POST", "param": "private-field"},
        ]}]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(fixture))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        result = output.getvalue()
        self.assertIn("area=profile-update method=POST parameter=firstName instances=1 evidence=absent", result)
        self.assertIn("area=profile-diet method=POST parameter=gender instances=1 evidence=present", result)
        self.assertIn("area=profile-delete method=POST parameter=_method instances=1 evidence=absent", result)
        self.assertIn("area=profile-other method=POST parameter=other-or-path", result)
        self.assertNotIn("private", result)

    def test_response_metadata_is_sanitized(self):
        fixture = {"site": [{"alerts": [{"pluginid": "6", "alertRef": "6-5", "confidence": "1", "riskcode": "3", "instances": [
            {"uri": "http://127.0.0.1:8000/profile/diet", "method": "POST", "param": "target",
             "response-header": "HTTP/1.1 200 OK\r\nSet-Cookie: private-fixture\r\n",
             "response-body": '<input name="firstName"><input name="lastName"><select name="target">private-body</select>'},
            {"uri": "http://127.0.0.1:8000/profile/update", "method": "POST", "param": "lastName",
             "response-header": "HTTP/1.1 302 Found\\r\\nLocation: private-location",
             "response-body": '<input name="email"><input name="_token">private-content'},
            {"uri": "http://127.0.0.1:8000/profile/diet", "method": "POST", "param": "gender",
             "response-header": "invalid private-header", "response-body": "private-text"},
        ]}]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(fixture))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        result = output.getvalue()
        self.assertIn("response_status=200 response_kind=profile-form-markers", result)
        self.assertIn("response_status=302 response_kind=form-markers", result)
        self.assertIn("response_status=unknown response_kind=other", result)
        self.assertNotIn("private", result)

    def test_validation_marker_does_not_expose_body(self):
        fixture = {"site": [{"alerts": [{"pluginid": "6", "alertRef": "6-5", "confidence": "1", "riskcode": "3", "instances": [
            {"uri": "http://127.0.0.1:8000/profile/diet", "method": "POST", "param": "weight",
             "response-body": '<ul id="profile-diet-weight-error"><li>private fixture</li></ul>'},
            {"uri": "http://127.0.0.1:8000/profile/update", "method": "POST", "param": "lastName",
             "response-body": '<input name="lastName">private fixture'},
            {"uri": "http://127.0.0.1:8000/profile/diet", "method": "POST", "param": "height"},
        ]}]}]}
        output = io.StringIO()
        with patch("sys.stdin", io.StringIO(json.dumps(fixture))), contextlib.redirect_stdout(output):
            self.assertEqual(self.module["main"](), 0)
        result = output.getvalue()
        self.assertIn("validation_error=present", result)
        self.assertIn("validation_error=absent", result)
        self.assertIn("validation_error=unknown", result)
        self.assertNotIn("private fixture", result)

    def test_invalid_reports_fail_closed(self):
        for value in ("not-json", "[]", "{}", '{"site":[null]}'):
            with self.subTest(value=value), patch("sys.stdin", io.StringIO(value)), contextlib.redirect_stdout(io.StringIO()):
                self.assertEqual(self.module["main"](), 1)

    def test_cli_reads_stdin_only(self):
        with patch("sys.stdin", io.StringIO('{"site":[]}')), contextlib.redirect_stdout(io.StringIO()), self.assertRaises(SystemExit) as result:
            runpy.run_path(str(SECURITY / "zap-summary.py"), run_name="__main__")
        self.assertEqual(result.exception.code, 0)


class SecretAuditTests(unittest.TestCase):
    def git(self, *args):
        subprocess.run(["git", *args], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        old = os.getcwd()
        self.addCleanup(os.chdir, old)
        os.chdir(self.tmp.name)
        self.git("init", "-q")
        self.git("config", "user.email", "test@example.invalid")
        self.git("config", "user.name", "Security test")
        Path("README.md").write_text("synthetic fixture", encoding="utf-8")

    def commit(self):
        self.git("add", "-A")
        self.git("commit", "-qm", "fixture")

    def audit(self):
        output = io.StringIO()
        status = 0
        with contextlib.redirect_stdout(output):
            try:
                runpy.run_path(str(SECURITY / "secret-audit.py"), run_name="__main__")
            except SystemExit as error:
                status = error.code
        return status, output.getvalue()

    def test_clean_repo_passes_and_example_env_is_allowed(self):
        Path(".env.example").write_text("APP_KEY=\n", encoding="utf-8")
        Path("image.bin").write_bytes(b"\x00test")
        Path("large.bin").write_bytes(b"\x00" * (4 * 1024 * 1024 + 1))
        self.commit()
        status, output = self.audit()
        self.assertEqual(status, 0)
        self.assertIn("current restricted paths: 0", output)
        self.assertIn("1 oversized objects skipped", output)

    def test_current_secret_and_restricted_file_fail_without_value(self):
        fixture = "APP_KEY=base64:" + "A" * 44
        Path(".env").write_text(fixture, encoding="utf-8")
        self.commit()
        status, output = self.audit()
        self.assertEqual(status, 1)
        self.assertIn("Current high-confidence pattern hits: 1", output)
        self.assertIn("current restricted paths: 1", output)
        self.assertNotIn(fixture, output)

    def test_history_is_reported_without_printing_old_value(self):
        fixture = "APP_KEY=base64:" + "B" * 44
        Path(".env").write_text(fixture, encoding="utf-8")
        self.commit()
        Path(".env").unlink()
        self.commit()
        status, output = self.audit()
        self.assertEqual(status, 0)
        self.assertIn("Historical-only pattern hits: 1", output)
        self.assertIn("historical restricted paths: 1", output)
        self.assertNotIn(fixture, output)


class SonarDiagnosticsTests(unittest.TestCase):
    def run_diagnostics(self, env, responses=None):
        output = io.StringIO()
        with patch.dict(os.environ, env, clear=True), contextlib.redirect_stdout(output):
            if responses is None:
                runpy.run_path(str(SECURITY / "sonar-diagnostics.py"))
            else:
                with patch("urllib.request.build_opener") as opener:
                    opener.return_value.open.side_effect = responses
                    runpy.run_path(str(SECURITY / "sonar-diagnostics.py"))
        return output.getvalue()

    @staticmethod
    def response(data):
        return io.BytesIO(json.dumps(data).encode())

    def test_missing_context_does_not_call_network(self):
        with patch("urllib.request.build_opener") as opener:
            result = self.run_diagnostics({"PR_NUMBER": "bad"})
            opener.assert_not_called()
        self.assertIn("not available", result)

    def test_sanitized_issues_and_coverage_support_period_variants(self):
        result = self.run_diagnostics({"PR_NUMBER": "2", "SONAR_TOKEN": "synthetic"}, [
            self.response({"issues": [{"rule": "python:S1", "severity": "MAJOR", "component": "app.py", "line": 7, "message": "private text"}, {"rule": "bad\nvalue"}]}),
            self.response({"components": [
                {"path": "security/one.py", "measures": [{"metric": "new_coverage", "period": {"value": "75.0"}}]},
                {"path": "security/two.py", "measures": [{"metric": "new_uncovered_lines", "periods": [{"value": "4"}]}]},
                {"name": "three.py", "measures": [{"metric": "new_lines_to_cover", "value": "10"}]},
                {"name": "empty.py", "measures": []},
            ]}),
        ])
        self.assertIn("python:S1 MAJOR app.py 7", result)
        self.assertIn("[redacted]", result)
        self.assertIn("75.0", result)
        self.assertIn("'new_uncovered_lines': '4'", result)
        self.assertIn("'new_lines_to_cover': '10'", result)
        self.assertNotIn("private text", result)
        self.assertNotIn("synthetic", result)
        self.assertNotIn("empty.py", result)

    def test_network_and_json_failures_are_reported_without_secrets(self):
        result = self.run_diagnostics({"PR_NUMBER": "2", "SONAR_TOKEN": "synthetic"}, [
            OSError("private token"), io.BytesIO(b"not JSON")
        ])
        self.assertIn("unavailable for issues/search", result)
        self.assertIn("unavailable for measures/component_tree", result)
        self.assertNotIn("private token", result)

    def test_redirect_handler_never_forwards_authorization(self):
        with patch.dict(os.environ, {}, clear=True), contextlib.redirect_stdout(io.StringIO()):
            module = runpy.run_path(str(SECURITY / "sonar-diagnostics.py"))
        self.assertIsNone(module["NoRedirect"]().redirect_request(None, None, 302, None, None, "https://example.invalid"))


if __name__ == "__main__":
    unittest.main()

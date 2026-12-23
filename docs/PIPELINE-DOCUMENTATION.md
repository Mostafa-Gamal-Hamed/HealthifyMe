# Pipeline documentation

Workflow: `.github/workflows/security.yml`. ZAP plan: `security/zap.yaml`.

The Laravel CI job installs locked dependencies, runs Composer Audit, PHPUnit with Xdebug coverage, and Node.js JavaScript regression tests with LCOV coverage, then submits analysis and both coverage reports to SonarCloud. The DAST job depends on Laravel CI, creates an isolated MySQL service, migrates the database, generates a temporary scan credential, seeds a low-privilege user and starts Laravel on loopback.

ZAP uses form authentication, a protected dashboard request expecting HTTP 200, scoped passive scanning, spider and active scan, followed by report generation and a Medium-or-higher failure threshold. Reports remain on the runner; only numeric scanner rule IDs, risks and counts are emitted. Do not publish raw reports. The workflow also runs a limited Git blob secret screen, builds frontend assets from the lockfile, and executes Chromium smoke tests with separate disposable regular and administrative accounts before ZAP. Verify authentication and actual scan completion from logs rather than relying solely on a final exit code.

Actions and container images use immutable references. Refresh them deliberately after security review; pinned content is not automatically patched. GitHub branch protection must require both Laravel CI and Authenticated DAST, with bypass restricted. Verify settings separately from the workflow file.

The workflow generates random database root and application credentials for each disposable MySQL container, bound only to loopback. Older workflow commits contained fixed disposable test credentials; the historical GitGuardian finding must be reviewed separately. The login credential is generated per run and masked. Never add production secrets or real data to this workflow.

Python security utilities have separate unit tests and a Cobertura XML coverage report. The Chromium browser smoke test lives in tests/browser because it is a test runner, not application code. JavaScript and Python coverage are imported alongside PHPUnit coverage; no coverage threshold is reduced.

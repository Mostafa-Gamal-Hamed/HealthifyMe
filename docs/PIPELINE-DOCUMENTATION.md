# Pipeline documentation

Workflow: `.github/workflows/security.yml`. ZAP plan: `security/zap.yaml`.

The Laravel CI job installs locked dependencies, runs Composer Audit and PHPUnit with Xdebug coverage, then submits analysis and coverage to SonarCloud. The DAST job depends on Laravel CI, creates an isolated MySQL service, migrates the database, generates a temporary scan credential, seeds a low-privilege user and starts Laravel on loopback.

ZAP uses form authentication, a protected dashboard request expecting HTTP 200, scoped passive scanning, spider and active scan, followed by report generation and a Medium-or-higher failure threshold. Reports remain on the runner; do not publish raw reports in this public repository. Verify authentication and actual scan completion from logs rather than relying solely on a final exit code.

Actions and container images use immutable references. Refresh them deliberately after security review; pinned content is not automatically patched. GitHub branch protection must require both Laravel CI and Authenticated DAST, with bypass restricted. Verify settings separately from the workflow file.

The workflow's database fixture credentials are for a disposable CI service only; they must not be reused or treated as production secrets. The login credential is generated per run and masked. Never add production secrets or real data to this workflow.

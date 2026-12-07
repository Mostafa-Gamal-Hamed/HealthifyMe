# Security assessment

## Evidence from the training baseline

- Composer Audit identified Laravel dependency advisories; the framework was updated and audit retested.
- PHPUnit ran 35 tests and 90 assertions before this portfolio hardening change.
- Xdebug and Clover coverage were integrated with SonarCloud.
- Authenticated ZAP was integrated into GitHub Actions. A Medium-or-higher alert triggered the configured non-zero exit status.
- Required status checks and digest pinning were exercised during training.

## Current review

The portfolio changes introduce additional authorization and seeder regression tests, baseline headers and documentation. Their results must be verified by the new CI run. Do not treat the previous test count as the current count.

## Release criteria

All required checks pass, findings are reviewed and validated, any accepted residual risk is explicitly recorded, raw scan output and credentials remain private, and the demo starts with synthetic data only. Review CSP and external scripts, role-specific access, uploads, input validation, and sensitive data handling. The project is not a full security assessment or production approval.

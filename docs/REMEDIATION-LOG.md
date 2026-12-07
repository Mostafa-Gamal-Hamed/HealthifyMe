# Remediation record

| Area | Change | Evidence / status |
| --- | --- | --- |
| Dependency security | Laravel framework security update | Audit passed in training; continue auditing |
| Access control | Explicit admin role allowlist | Existing PHPUnit regression tests |
| Record authorization | Scoped administrative user queries and constrained status mutations | Added tests; new CI verification pending |
| Demo data | Explicit local-only credential, synthetic accounts and environment guard | Added tests; new CI verification pending |
| Response headers | Baseline nosniff, frame and referrer policy | Added test; new CI verification pending |
| Pipeline integrity | Pinned actions and Docker images | Training execution confirmed |
| Rich text and output contexts | Server-side HTML sanitization and encoding in selected dynamic views | Regression tests added; browser verification pending |
| Public contact form | Request throttling, length bounds and optional notification recipient | Tests added; new CI verification pending |
| Content Security Policy | Report-only baseline while legacy scripts are migrated | Enforcement pending |
| DAST | Medium-or-higher failure policy | Confirmed; remaining alerts require remediation and retest |

This record intentionally omits raw reports, secret values and details of unresolved findings. Do not mark pending items as fixed until verification succeeds.

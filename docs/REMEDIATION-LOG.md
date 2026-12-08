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
| Content Security Policy | Enforced nonce policy, delegated handlers and local asset build | Browser and DAST retesting pending |
| External resources | Removed external fonts and map embed; retained versioned editor with existing SRI | DAST retesting pending |
| Sensitive data | Restricted public recipe author fields; removed demo contact details; added limited Git history screening | Historical fixture values require private review |
| Browser verification | Chromium smoke test of authentication, profile and admin controls | New CI execution pending |
| DAST | Medium-or-higher failure policy | Confirmed; remaining alerts require remediation and retest |

This record intentionally omits raw reports, secret values and details of unresolved findings. Do not mark pending items as fixed until verification succeeds.

| Vendored jQuery Validation | Replace 1.19.3 with upstream 1.22.1 minified distribution (MIT) | Browser validation and ZAP retest pending; attribution of rule 10003 not yet confirmed |

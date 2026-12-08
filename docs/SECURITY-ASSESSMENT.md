# Security assessment

## Evidence from the training baseline

- Composer Audit identified Laravel dependency advisories; the framework was updated and audit retested.
- PHPUnit ran 35 tests and 90 assertions before this portfolio hardening change.
- Xdebug and Clover coverage were integrated with SonarCloud.
- Authenticated ZAP was integrated into GitHub Actions. A Medium-or-higher alert triggered the configured non-zero exit status.
- Required status checks and digest pinning were exercised during training.

## Current review

The portfolio changes introduce additional authorization and seeder regression tests, baseline headers, rich-text sanitization, context-aware encoding in selected templates and bounded contact requests. The earlier portfolio CI run executed 42 tests, with one failure caused by an interactive production seeding prompt. The test was corrected to exercise the environment guard directly; a new CI run is required. The prior authenticated DAST run completed its requestor, spider, active scan, passive wait and report stages before returning the configured failure. A nonce-based enforcing CSP is now implemented, with script attributes disabled and legacy inline handlers migrated. Inline style attributes remain permitted for UI compatibility; browser and DAST retesting are pending. Historical seed fixtures contained literal passwords and non-example email addresses; current fixtures use synthetic data. Previously exposed credentials require private review and rotation if ever used. A targeted history review did not find commits touching the common environment or database files checked; it is not a complete history audit. Do not treat the previous test count as the current count.

## Release criteria

All required checks pass, findings are reviewed and validated, any accepted residual risk is explicitly recorded, raw scan output and credentials remain private, and the demo starts with synthetic data only. Complete CSP migration and browser smoke tests; review external scripts, role-specific access, uploads, input validation, and sensitive data handling. The project is not a full security assessment or production approval.

## Verification update

The enforced-CSP revision passed 58 PHPUnit tests (234 assertions) and the limited secret screening (834 text blobs). The SonarCloud gate failed on new-code coverage and security rating, so browser and DAST verification were skipped. JavaScript coverage tests, additional diagnostics and per-run disposable database credentials are now being introduced. Their results remain pending. A GitGuardian alert refers to a historical workflow commit; the current and historical credentials require independent triage. No gate thresholds were lowered.

## Quality gate and browser verification update

Commit c9da110 passed the SonarCloud Quality Gate with 97.9% new-code coverage, zero new issues and zero security hotspots. PHP, JavaScript and Python tests passed. Browser smoke completed the selected functional interactions but failed its final check (11 CSP log entries, one JavaScript exception). The subsequent changes extract the bundled SweetAlert stylesheet to a local CSS asset and remove unused admin template initializers that target absent elements. Browser and authenticated DAST revalidation remain required. No CSP relaxation or alert suppression is used.

## Authenticated scan update

Commit 8dd4529 passed the browser smoke test, SonarCloud, and all preceding checks. The authenticated ZAP scan completed and reported one High finding (rule 10003, vulnerable JavaScript library) and no Medium findings in its sanitized summary. The specific library was not identified by that summary. Source review independently identified an outdated jQuery Validation 1.19.3 distribution; it is being replaced by the upstream 1.22.1 release. The next scan will report only allowlisted public library paths for rule 10003. The finding remains open until retested. Lower-severity findings also require triage.

## Dependency remediation retest

Commit e8c8d28 passed all preceding checks and the browser smoke test. The authenticated ZAP retest no longer reported rule 10003 (vulnerable JavaScript library). A new High alert appeared under rule 6 (Path Traversal), with two instances. The existing sanitized report did not identify the affected route, parameter, confidence, or evidence. The finding remains open and unconfirmed pending targeted triage; it has not been suppressed. Additional diagnostics report only fixed route categories, allowlisted parameter names, confidence and alert references, without raw requests, attack strings or evidence. The three-minute active scan is time-limited, so absence of a finding in one run is not proof of complete remediation.

## Diagnostic quality gate correction

Commit c773898 passed the PHP, JavaScript and Python test steps but SonarCloud reported S2068 twice on the password-reset route labels in the new diagnostic mapping. DAST was skipped. Credential-related field names and reset-route labels are now omitted from the public diagnostic categories and grouped under the existing generic labels. A regression assertion covers this redaction. The security gate remains unchanged; Path Traversal is still unconfirmed and requires the next authenticated scan for triage.

## Path traversal triage: run 47867109840

Commit be6eaae passed Laravel CI, including SonarCloud, and browser functional testing. The authenticated ZAP scan completed with four High/Low-confidence rule 6-5 instances: one newsletter POST email field, two profile POST instances (field not identified), and one unclassified POST instance. The ZAP upstream PathTraversalScanRule implements alert reference 6-5 as an unmatched, low-confidence heuristic based on HTTP response differences, not matched file-content evidence. Review of NewsletterController, ProfileController, ProfileUpdateRequest and DietInfoRequest found validation and database operations, not a direct request-controlled file-read operation. This is not yet sufficient to classify the alerts as false positives. Added targeted feature tests use a temporary synthetic marker file outside the public web root and verify rejection of file-path values in email fields, handling of text as data, preservation of record ownership, and successful valid newsletter subscription. These tests do not replay the exact scanner requests; the unclassified instance and exact profile fields remain unresolved. No alert filters or threshold changes have been applied. The final release remains blocked pending verification and private evidence review.

Upstream rule: https://github.com/zaproxy/zap-extensions/blob/main/addOns/ascanrules/src/main/java/org/zaproxy/zap/extension/ascanrules/PathTraversalScanRule.java

## Profile validation and focused DAST follow-up

Run 47869230779 on cf42266 passed 62 PHP tests (263 assertions), 12 Python tests, JavaScript tests, SonarCloud and browser smoke. DAST still reported three High-risk, Low-confidence rule 6-5 instances in profile POST requests; the four earlier canary tests passed but do not prove the alerts false. The current change fixes an independently identified validation gap: diet gender and weekly workout hours now match the database enum/integer schema, and percentage values are bounded. Added feature tests verify invalid form submissions and valid HTML method overrides. The sanitized report now distinguishes known profile forms, allowlisted non-secret fields and whether the scanner supplied evidence, never its content. This is not a confirmed path traversal fix. Keep the Medium gate unchanged and do not merge until the new run and outstanding alert triage are complete.

## Focused target-field triage

Run 47880396813 (6ba0e96) passed Laravel CI and browser smoke; ZAP reported a single High/Low-confidence rule 6-5 finding in the profile-diet POST form, parameter target, with no instance evidence. The effective PATCH handler validates target against four explicit diet goals and passes the validated value to an Eloquent database field; the inspected model contains no file-read operation. A new targeted test submits a synthetic file path, checks validation rejection and no marker disclosure or database write, and verifies each legitimate goal. This is strong source-level evidence against a direct file-read sink in this field, but the exact original scanner request and response have not been independently replayed. The finding remains open until triage is complete. No scan rules or severity gates were changed.

## Response-level follow-up

Run 47882215342 passed 65 PHP tests (299 assertions), 13 Python tests, SonarCloud and browser smoke. Rule 6-5 returned three Low-confidence, High-risk alerts without evidence in profile fields gender, treatment and lastName; target was absent in that run. The varying fields and short scan duration limit reproducibility. Switch the runner-private JSON report to the upstream traditional-json-plus template, and emit only HTTP status and fixed response-form marker categories, not response contents, headers, tokens, or raw requests. Use one active-scan thread and a longer eight-minute scan budget to reduce request interference and improve coverage. Form markers are diagnostic, not proof of a false positive. Keep the Medium blocking threshold, with no alert exclusions. Full reports remain runner-local and are not uploaded. Verification of the new scan remains pending.

## HTML form validation response triage

Run 47884053586 on 0ae0a70 passed 65 PHP tests (299 assertions), 14 Python tests, SonarCloud and browser smoke. ZAP reported one High/Low-confidence rule 6-5 instance in the weight field of the profile-diet form, with no evidence, HTTP 200 and profile form markers. The numeric validation rule rejects nonnumeric paths. Laravel's normal HTML validation redirects back to a form that may return HTTP 200; this is a plausible explanation, not a confirmed replay of the scanner request. Added stable field-specific error element IDs and a feature test for the actual HTML POST/method-override redirect and subsequent form display, no database mutation or marker disclosure, followed by a valid submission. The sanitized summary now indicates whether the exact field's validation-error element is present in the scan response. No alert filters, blocking thresholds or authentication checks have been relaxed. The finding remains open pending verification.

## Explicit invalid diet form response

The isolated invalid-severity experiment returned exit code 2 and has been reverted in full. The application scan continues to use errorLevel Medium. Run 48071838754 again reported one High/Low-confidence 6-5 alert in the weight field, with no file evidence, HTTP 200, profile form markers and no specific validation-error marker. The prior HTML regression passed, but the exact scanner exchange was not reproduced. The diet form now returns HTTP 422 with the original profile view and field-level errors for invalid HTML requests instead of redirecting to a page that can return 200. JSON validation and successful update redirects remain unchanged. Only scalar allowlisted form values are retained for rendering, and the invalid response is marked no-store. The regression test now checks the direct 422 response, no file marker disclosure, no invalid database write and subsequent valid submission. This changes normal invalid-form HTTP behavior (not scanner-specific behavior); it is not proof that a traversal vulnerability existed or that the scanner finding is resolved. The Medium gate and all active rules remain enforced. Retesting is required.

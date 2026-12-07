# Third-party frontend asset updates

## jQuery Validation

- Current source: https://github.com/jquery-validation/jquery-validation/tree/1.22.1
- Upstream distribution: `dist/jquery.validate.min.js`
- Local path: `public/js/jquery.validate.min.js`
- Version: 1.22.1
- License: MIT (upstream notice retained)
- Previous version: 1.19.3
- Reason: known vulnerabilities in older jQuery Validation releases, including CVE-2022-31147.
- Verification: contact-form initialization, invalid-form rejection, and authenticated ZAP retest.

The existing Sonar exclusion for minified third-party distributions is unchanged; first-party code remains subject to the quality gate. Vendored assets are not covered by Composer Audit and should be inventoried and updated separately. A clean scan is not a guarantee of dependency safety.

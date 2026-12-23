# HealthifyMe | Application Security Portfolio

A Laravel nutrition and meal-planning application used as a hands-on application security and DevSecOps project. The project demonstrates how an existing full-stack application can be hardened and continuously tested, not a production-ready health service.

[Security workflow](https://github.com/Mostafa-Gamal-Hamed/HealthifyMe/actions/workflows/security.yml) · [Security integration PR](https://github.com/Mostafa-Gamal-Hamed/HealthifyMe/pull/2) · [Security policy](SECURITY.md)

## What this project demonstrates

| Area | Implementation |
| --- | --- |
| Secure code review | Server-side role allowlists, object-level authorization and regression tests |
| SAST | SonarCloud static analysis and enforced quality gate |
| SCA | Composer audit against the lockfile; dependency remediation and retesting |
| DAST | Authenticated OWASP ZAP automation against an isolated Laravel/MySQL instance |
| Testing | PHPUnit, Xdebug and Clover coverage imported by SonarCloud |
| CI/CD hardening | Read-only workflow token, disabled persisted checkout credentials, pinned actions and container images |
| Test isolation | Temporary database, generated scan credentials and environment-restricted seeding |

## Security pipeline

```mermaid
flowchart TD
    PR[Pull request to main] --> CI[Laravel CI]
    CI --> SCA[Composer audit]
    SCA --> TEST[PHPUnit and Clover coverage]
    TEST --> SAST[SonarCloud quality gate]
    SAST --> DAST[Authenticated ZAP scan]
    DAST --> GATE[Required checks and branch protection]
    GATE --> MERGE[Merge eligible when all checks pass]
```

The DAST automation plan intentionally fails on Medium or higher alerts. Previous training runs demonstrated that policy; remediation and final verification are required before release. A nonce-based enforcing CSP and delegated UI events are implemented; browser and DAST revalidation are required before release. Inline style attributes remain permitted for existing UI compatibility. A green automated scan is not evidence that all vulnerabilities are absent.

## Local setup

Use PHP 8.4 (as in CI), Composer, MySQL and a disposable local database. Node.js/npm are required to build frontend assets. The contact form stores local demo messages; configure CONTACT_RECIPIENT only with a mailbox you control if notifications are needed.

1. Clone the repository and check out the branch to review.
2. Run `composer install`.
3. Copy `.env.example` to `.env`. Configure a dedicated local MySQL database and credentials; never point this demo at a live database.
4. Run `php artisan key:generate`, then `php artisan migrate`.
5. Optional demo data: set a unique local-only `DEMO_SEED_PASSWORD` (at least 16 characters) in your shell and run `php artisan db:seed` against the fresh local database. The demo super-admin is `superadmin@example.test`; other seeded roles receive random passwords. Never reuse a real password or expose this instance publicly.
6. Run `php artisan storage:link` if serving uploaded demo assets. Build frontend assets with `npm ci` and `npm run build` before starting the app.
7. Start the local app with `php artisan serve`.

Run `php artisan test` and `composer audit --locked`. For Clover coverage, enable Xdebug coverage mode and run `vendor/bin/phpunit --coverage-clover=coverage.xml`. Tests use an in-memory SQLite database.

## Reviewer guide

- [Security architecture](docs/SECURITY-ARCHITECTURE.md)
- [Threat model](docs/THREAT-MODEL.md)
- [Security assessment and verification status](docs/SECURITY-ASSESSMENT.md)
- [Pipeline documentation](docs/PIPELINE-DOCUMENTATION.md)
- [Remediation record](docs/REMEDIATION-LOG.md)

## Scope and limitations

Educational application only. Use synthetic data, isolated environments and authorized targets. Do not enter personal or medical records. Raw scanner reports are not committed. The project is not a security certification or a claim of production readiness.

Maintained by Mostafa Gamal Hamed as a practical AppSec portfolio project.

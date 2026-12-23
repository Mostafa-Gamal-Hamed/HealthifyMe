# Threat model (STRIDE)

## Scope

Laravel web routes, browser sessions, user and administrator roles, diet records, uploads, mail, database and automated security pipeline. This is a preliminary design-level analysis, not a completed penetration test.

| Category | Asset / threat | Control or review objective |
| --- | --- | --- |
| Spoofing | Account/session impersonation | Password hashing, session regeneration, login throttling, verified identity |
| Tampering | Unauthorized record changes | Server-side role and object checks, CSRF protection, validated inputs |
| Repudiation | Untraceable administrative changes | Review audit logging and retention; avoid recording sensitive payloads |
| Information disclosure | Private profile/health data, credentials | Record scoping, private configuration, synthetic fixtures, restricted logs |
| Denial of service | Excessive requests and dependency flaws | Throttling, input bounds, dependency audit and resource limits |
| Elevation of privilege | Role escalation or unsafe defaults | Explicit role allowlists, scoped queries, test account isolation |

## Review boundaries

The administrative roles and record access rules require further business-owner validation. Authentication testing with one DAST user does not exercise all roles. No live service or real health records are in scope.

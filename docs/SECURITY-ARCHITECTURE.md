# Security architecture

## Components and trust boundaries

- Browser: untrusted request data and session cookies; public content, authenticated dashboard and administration.
- Laravel web application: routing, authentication, email verification, validation, Eloquent and Blade templates.
- MySQL: user profiles, diet information, administrative content and request data.
- Filesystem: local/public uploads and assets.
- Mail/queue services: verification, contact and newsletter delivery.
- CI runner: separate trust domain; short-lived MySQL service and ZAP container, no production data.

```mermaid
flowchart LR
    B[Browser] -->|HTTP locally / HTTPS in deployment| A[Laravel web app]
    A --> D[(Database)]
    A --> F[File storage]
    A --> M[Mail / queue]
    G[GitHub Actions] --> T[Isolated Laravel + MySQL]
    Z[ZAP container] --> T
```

## Control design

Authentication and verification protect user dashboard routes. Administrative middleware uses explicit role allowlists. Object-level checks must additionally constrain which records each administrative operation can target. Test-only seeding is environment-gated. Sensitive configuration belongs in the runtime environment, not source code.

Baseline response headers are implemented in a global middleware. A nonce-based enforcing CSP restricts scripts and blocks inline event-handler attributes; style attributes are retained for legacy UI compatibility. Browser validation and DAST retest are release tasks. HSTS is set only on HTTPS responses. External font stylesheets and the unconfigured CAPTCHA were removed; the TinyMCE CDN remains narrowly allowed with existing integrity attributes.

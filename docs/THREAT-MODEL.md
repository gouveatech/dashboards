# Threat model

## Protected assets

- Integrity of server-rendered dashboard markup and same-origin widget navigation.
- Separation of tenant/business data performed by the host application.
- Availability and predictable resource use for caller-provided display collections.

## Trust boundaries

- Labels, values, descriptions, assistant text and widget paths are constructor inputs and are treated as untrusted.
- `TrustedHtml` slots are not part of the dashboard data API. If an application inserts package output elsewhere, that application is responsible for the trust decision.
- A widget URL can be validated as same-origin by syntax, but a URL is not authorization. Each route must authenticate the requester, resolve the current tenant and authorize the data independently.
- UI Live parses and sanitizes returned fragments. Dashboard does not bypass that runtime or accept server-supplied executable code.

## Controls

- UTF-8 and control-character checks, byte limits, fixed lists and maximum item counts bound input and rendering work.
- UI `Element` performs contextual escaping; UI `RenderScope` enforces unique IDs within a page.
- Widget and assistant links reject external, protocol-relative, fragment, whitespace and backslash URLs.
- Lazy loading uses the optional UI Live Frame link contract. There is no polling, inline JavaScript or server-controlled JavaScript.
- CSS and modules are external Assets with content hashes and SRI. Import maps require an application CSP nonce.
- The package does not hold tenant state globally and does not access databases.

## Residual risks and exclusions

- Application routes can still leak data if they omit authorization or tenant scoping; the package cannot infer those policies.
- Caller-created `TrustedHtml` can contain unsafe markup because that type is a trust assertion, not a sanitizer.
- A widget response can be large or slow. The application must bound endpoint output and enforce transport limits.
- P1 does not provide AI, data-source adapters, cross-request caching, live polling or replay protection.

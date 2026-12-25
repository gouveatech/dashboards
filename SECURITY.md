# Security Policy

Report vulnerabilities privately through the GitHub Security tab for `gouveatech/dashboards`. Do not include real customer data in reports or tests.

Dashboard rendering treats labels, values, summaries and descriptions as text. Widget and assistant links must be bounded same-origin absolute paths. The package does not authenticate requests, resolve tenants, authorize widget routes, sanitize caller-created `TrustedHtml`, or query a data source; applications must enforce those controls at each endpoint.

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | Yes |

Supported PHP versions: 8.1–8.5.

Rendering cost is bounded: collection counts and text lengths are capped, so a dashboard with every limit at its maximum stays near 200 KB of HTML. Automatic widget loading is same-origin only and never navigates the page; see the [threat model](docs/THREAT-MODEL.md).

# Security Policy

Report vulnerabilities privately through the GitHub Security tab for `gouveatech/dashboards`. Do not include real customer data in reports or tests.

Dashboard rendering treats labels, values, summaries and descriptions as text. Widget and assistant links must be bounded same-origin absolute paths. The package does not authenticate requests, resolve tenants, authorize widget routes, sanitize caller-created `TrustedHtml`, or query a data source; applications must enforce those controls at each endpoint.

Supported PHP versions: 8.1–8.5.

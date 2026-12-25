# AI agent notes

- Read `docs/ARCHITECTURE.md` and `docs/THREAT-MODEL.md` before changing contracts.
- Keep dashboard inputs display-only. Do not add database queries, tenant resolution, authorization or business calculations here.
- Use `Element`/`TrustedHtml` from `gouveatech/ui`; do not concatenate caller input into HTML.
- Keep widget URLs same-origin and preserve the ordinary link fallback when UI Live is absent.
- Keep UI Live optional and publish modules as external Assets. Do not introduce inline script, inline style, Node.js or a SPA dependency.
- Preserve collection bounds and run `composer check` plus `composer browser` after UI changes.

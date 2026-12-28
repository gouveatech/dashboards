# Changelog

## 0.2.0 — 2026-12-28

- The license is now source-available under MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and
  Attribution Addendum 1.0. Earlier releases (`v0.1.0`) remain under their original MIT terms.
- Composer requirements now accept the source-available releases of: `gouveatech/assets` ^0.1.0 || ^0.2.1, `gouveatech/ui` ^0.1.1 || ^0.2.0.
- PHP code, APIs and behavior are unchanged.

## 0.1.0 — 2026-12-25

First stable release. See [the release notes](docs/RELEASE-NOTES-v0.1.0.md).

- Added bounded PHP dashboard composition for display-ready KPIs, operation bands, compact timelines, contextual disclosures and same-origin widget links.
- Added an optional UI Live frame adapter and external visibility controller with a standard link fallback.
- Added responsive, token-based Dashboard styles and an Assets catalog.

### Independent audit fixes (GT-FRAMEWORK-065)

- The contextual help panel is anchored inside the assistants container; it previously extended off-screen to the left. Help disclosures now form one exclusive group per dashboard.
- Automatic widget loading fetches its frame directly and never navigates the page. A missing or mismatched frame, an `X-GT-Visit` response or an error leaves the ordinary link in place and shows the frame's error label.
- Widgets inside hidden containers wait until they are rendered.
- KPI cards sit under a visually hidden `Indicadores` heading, so heading levels no longer skip.
- Display text and widget URLs reject C1 control characters, and required text must contain a visible character.
- Timeline instants must fall within the years 0001–9999 so `datetime` stays valid HTML.
- The "loads when visible" placeholder is hidden when the UI Live runtime is not running.

# gouveatech/dashboards v0.1.0

First stable release of the GouveaTech Dashboards library for PHP 8.1–8.5 (MIT). It composes server-rendered operational dashboards from display-ready data and returns them as `gouveatech/ui` `TrustedHtml`. Widget links are ordinary same-origin HTTP links, so the dashboard works without JavaScript; `gouveatech/ui-live` is an optional progressive enhancement that loads widget frames when they approach the viewport.

## Highlights

- Immutable, validated `Dashboard`, `KpiCard`, `OperationBand`, `OperationMetric`, `CompactTimeline`, `TimelineEntry`, `ContextualAssistant` and `DashboardWidget` contracts; `MetricTone` for semantic tones.
- `DashboardRenderer::render(Dashboard, RenderScope, ?WidgetRendererInterface)` renders in the caller's UI render scope. `LinkWidgetRenderer` (default) emits plain links; `UiLiveFrameWidgetRenderer` emits one UI Live Frame per widget with the same link as fallback.
- Responsive, token-based stylesheet and an optional external widget controller module, both published through `gouveatech/assets` (`DashboardAssets`, `UiLiveDashboardAssets`). No inline script or style.
- Contextual help disclosures form one exclusive group per dashboard and their panels stay inside the viewport.

## Guarantees and limits

- Text is validated UTF-8 without C0/C1 control characters (tab and line breaks excepted), required text must contain a visible character, and everything is escaped. Widget and assistant links must be bounded same-origin absolute paths.
- At most 12 KPIs, 8 operation bands (12 metrics each), 4 timelines (25 entries each), 8 assistant disclosures and 12 widgets per dashboard. With every collection full and every field at its maximum length the output is about 200 KB.
- Timeline instants must fall within the years 0001–9999, so `datetime` attributes stay valid.
- Automatic widget loading fetches the frame itself and never navigates the page: a missing or mismatched frame, an `X-GT-Visit` response, a 5xx status or a network error leaves the link in place and shows the frame's error label. Widgets inside hidden containers wait until they are rendered.
- `DashboardWidget::frameId()` does not include the render-scope prefix: widget IDs must be unique in the whole HTML document.
- Interface strings (for example "Indicadores", "Faixas de operação", "Abrir widget", "Ajuda contextual" and the empty-timeline messages) are fixed in pt-BR in this version. Bidirectional override characters inside a label are accepted (escaped) and can reorder that label visually.
- Accessibility was checked with automated tests and keyboard, focus, heading-order, contrast and layout measurements in real Chrome at true viewport widths; no screen-reader or physical-device testing was done and no WCAG conformance is claimed.
- Dashboards does not query data, calculate metrics, authenticate, authorize or resolve tenants; each widget route must enforce those controls itself.

## Verification

- Independent audit GT-FRAMEWORK-065 approved functional commit `fee3593f4bc0dafda8a48e214a94db5915fbaea5` after fixing nine findings, each with a regression test: help panel off-screen (D1), automatic load navigating the page on a mismatched frame (D2), hidden widgets loading eagerly (D3), skipped heading level (D4), C1 controls accepted (D5), blank required text (D6), out-of-range timeline years (D7), a misleading no-JavaScript placeholder (D8) and a browser harness that did not exercise real widths or native scrolling (D9).
- CI: PHP 8.1–8.5 on Ubuntu and Windows (36 tests, 88 assertions), minimal runtime without UI Live, real Chrome checks on Ubuntu and Windows driven through the DevTools Protocol (layout at seven widths, dark theme, lazy loading by real wheel scrolling, adverse frames, hidden widgets, strict CSP, no JavaScript), PHPStan max, Composer strict and audit, the example, Code Audit and Git metadata.

## Requirements

`php >=8.1 <8.6`, `gouveatech/ui ^0.1.1` and `gouveatech/assets ^0.1.0`. `gouveatech/ui-live ^0.1.0` is suggested.

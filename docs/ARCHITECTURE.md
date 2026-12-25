# Architecture and public contracts

## Data and rendering

`Dashboard` is an immutable display definition. It accepts lists of `KpiCard`, `OperationBand`, `CompactTimeline`, `ContextualAssistant` and `DashboardWidget` objects. Constructors reject invalid UTF-8, C0 and C1 control characters (tab, line feed and carriage return excepted in text), required text without a visible character, timeline instants outside the years 0001–9999, non-list collections, excessive counts and duplicate widget IDs. Collections are bounded to 12 KPIs, 8 operation bands, 4 timelines, 8 assistant disclosures and 12 widgets; a timeline holds at most 25 entries and an operation band at most 12 metrics.

`DashboardRenderer::render(Dashboard, RenderScope, ?WidgetRendererInterface)` composes markup in the caller's UI render scope. KPI shells use the existing `gouveatech/ui` `card` component. The package owns the dashboard-specific KPI display composition because UI 0.1.1 has a generic `Card`, not a public `KpiCard` class. Values are presentation strings; no chart math, currency conversion or data fetch is performed.

`Element` and `TrustedHtml` from UI build output. User-facing text passes as plain strings and is escaped contextually. Dashboard renders no inline scripts or styles. The CSS is an external Assets definition and uses registered Design System tokens.

## Widget contract

`DashboardWidget` accepts only a same-origin absolute path beginning with one slash; schemes, protocol-relative paths, fragments, C0 and C1 controls, ASCII whitespace, backslashes and paths above 2,048 bytes are rejected. Percent-encoded sequences stay inside the path: `/%2F%2Fhost` is a local path, not a host. The default `LinkWidgetRenderer` renders a normal link.

When UI Live is installed, `UiLiveFrameWidgetRenderer` produces one `Frames::region()` per widget, with a matching stable frame ID and a normal link fallback. `UiLiveDashboardAssets` provides an external controller module. `IntersectionObserver` starts the frame when it is rendered and approaches the viewport, with passive scroll/resize checks as a fallback; widgets inside hidden containers wait. The automatic load fetches the frame itself with UI Live's request headers and morphs the sanitized region with UI Live's `morph()`. It never navigates the page: a missing or mismatched frame, an `X-GT-Visit` header, a 5xx status or a network error leaves the ordinary link in place and shows the frame's localized error label. Only a person's click on that link follows UI Live's normal rules, including its full-navigation fallback. The controller removes its observer and listeners after activation or disconnection and aborts its request when disconnected or when UI Live starts its own visit. It does not poll or embed endpoint code. Applications must return the same frame ID and independently authorize every widget route.

`DashboardWidget::frameId()` is `gt-dashboard-<id>` and does not include the render scope's ID prefix, because the endpoint must answer with the same ID. A shared `RenderScope` refuses a second dashboard with the same widget ID; render scopes with different prefixes cannot detect it, so widget IDs must be unique in the whole HTML document.

## Package boundaries

- Required: UI for safe components and render-scoped IDs; Assets for hashed external CSS/ES module publication.
- Optional: UI Live for frame navigation and visibility loading.
- Evaluated but not required in P1: Core, DataLayer, DataGrid, Charts, Calendar, Design System as a direct dependency. UI already depends on Design System. The dashboard receives precomputed display data and widget URLs; route-specific packages remain at their endpoint.
- No global mutable PHP state, database access, background polling, SPA runtime, tenant resolver, business policy or AI provider.

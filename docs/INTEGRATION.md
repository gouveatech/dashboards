# Integration

## Required packages

`gouveatech/ui` supplies the `Card`, `EmptyState`, HTML escaping and per-page `RenderScope` contracts. `gouveatech/assets` publishes the stylesheet and verifies its hashed URL and SRI. The Design System is provided transitively by UI; applications load its foundation CSS before UI and Dashboard styles.

## Optional UI Live widget frames

Install `gouveatech/ui-live` only when deferred frame navigation is wanted. Use `UiLiveFrameWidgetRenderer` when rendering the dashboard and include the `UiLiveDashboardAssets` definition in an Assets build. The module imports the UI Live runtime under `gouveatech-ui-live/ui-live.mjs`; map that specifier to the UI Live asset URL in an import map rendered with an application-generated CSP nonce. Include the dashboard controller through `HtmlAssetRenderer::moduleScript()`. `IntersectionObserver` starts each frame within 120 pixels of the viewport; passive scroll and resize checks provide a fallback. Each controller activates its frame once and removes its observer and listeners after activation or disconnection.

The server route remains responsible for authentication, authorization, tenant isolation and response shaping. A frame response must contain the matching `data-gt-frame` ID. The ordinary link remains usable with JavaScript disabled or before the runtime is available.

## Other framework packages

Core service registration, DataLayer queries, DataGrid tables, Charts and Calendar views are not constructed by the dashboard package in P1. Pass formatted values to `KpiCard`; expose package output on a separately authorized `DashboardWidget` route. This keeps those runtime dependencies optional and avoids duplicating their domain behavior.

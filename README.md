# GouveaTech Dashboards

PHP-first composition for server-rendered operational dashboards. Version 0.1.0 provides display-ready KPI cards, bounded operation bands, compact timelines, contextual disclosures and optional deferred UI Live widgets. It does not query databases or calculate business metrics.

| | |
|---|---|
| Package | `gouveatech/dashboards` |
| PHP | `>=8.1 <8.6` |
| License | Source-available (see [LICENSE](LICENSE)) |
| Required runtime packages | `gouveatech/ui`, `gouveatech/assets` |
| Optional runtime package | `gouveatech/ui-live` |

## Install

```sh
composer require gouveatech/dashboards:^0.2
```

UI Live is optional. Without it, widget links navigate as ordinary same-origin HTTP requests. The runtime has no React, Vue, Tailwind, Node.js, NPM, database driver or AI provider requirement.

## Render a dashboard

```php
use DateTimeImmutable;
use GouveaTech\Dashboards\CompactTimeline;
use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\KpiCard;
use GouveaTech\Dashboards\MetricTone;
use GouveaTech\Dashboards\OperationBand;
use GouveaTech\Dashboards\OperationMetric;
use GouveaTech\Dashboards\TimelineEntry;
use GouveaTech\Ui\Ui;

$dashboard = new Dashboard(
    'Operação',
    kpis: [new KpiCard('Ordens abertas', '24', 'Atualizado às 14:30')],
    operationBands: [new OperationBand('Fila de produção', [
        new OperationMetric('Aguardando revisão', '3', MetricTone::Warning),
        new OperationMetric('Em produção', '12', MetricTone::Info),
    ])],
    timelines: [new CompactTimeline('Atividade recente', [
        new TimelineEntry(new DateTimeImmutable('2026-12-25T14:00:00-03:00'), '14:00', 'Ordem liberada'),
    ])],
);

echo (new DashboardRenderer())->render($dashboard, (new Ui())->scope());
```

`KpiCard` accepts presentation strings. The application owns data access, arithmetic, currency and locale formatting. HTML text is escaped by `gouveatech/ui`; `TrustedHtml` is not accepted for labels or values.

## Widgets and optional UI Live

Every widget has a validated same-origin path and a stable short ID:

```php
use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Dashboards\Integration\UiLive\UiLiveFrameWidgetRenderer;
use GouveaTech\Ui\Ui;

$widgets = [new DashboardWidget('sales', 'Vendas', '/dashboard/widgets/sales', 'Resumo diário.')];
$widgetDashboard = new Dashboard('Operação', widgets: $widgets);
$ui = new Ui();
$html = (new DashboardRenderer())->render($widgetDashboard, $ui->scope(), new UiLiveFrameWidgetRenderer());
```

The widget renderer creates an HTML Frame containing an ordinary link. `DashboardWidget::frameId()` returns the stable ID for a matching response. The optional external controller loads that frame when it is rendered and approaches the viewport; this automatic load never navigates the page, and a failed or mismatched response leaves the link in place. Widget IDs must be unique in the whole document. The endpoint must return a full page for ordinary navigation and a matching `data-gt-frame` region when UI Live requests that frame. Each route still performs its own authentication, authorization and tenant scoping.

Load the controller only when UI Live is part of the application. Publish `UiLiveDashboardAssets::catalog()` and UI Live assets with `gouveatech/assets`; map `gouveatech-ui-live/ui-live.mjs` to its published asset URL in the page's nonce-protected import map, then include the dashboard module as an external module script. No executable inline script or style is emitted.

## Assets

Publish the stylesheet through `DashboardAssets::catalog()` and the application's normal `gouveatech/assets` build. It uses existing Design System semantic tokens and contains no inline styles.

## Development and verification

```sh
composer install
composer check
composer browser
```

The CI matrix runs PHP 8.1–8.5 on Ubuntu and Windows, a real-browser check on both operating systems, a minimal runtime without UI Live, Code Audit and Git metadata checks.

Read the [release notes](docs/RELEASE-NOTES-v0.1.0.md), [architecture](docs/ARCHITECTURE.md), [integration](docs/INTEGRATION.md), [accessibility](docs/ACCESSIBILITY.md), [security](SECURITY.md), [threat model](docs/THREAT-MODEL.md) and [AI documentation](docs/ai/README.md). Interface strings are fixed in pt-BR in 0.1.0.

## License

Starting with `v0.2.0`, this package is source-available under the MIT License, Commons Clause 1.0 and
GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, modification and
integration into commercial software and SaaS, and restricts selling or hosting the package itself or a
substantially equivalent derivative. Earlier releases (`v0.1.0`) remain under their original MIT terms. This is not an
OSI-approved open source license. See [LICENSE](LICENSE).

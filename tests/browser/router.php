<?php

declare(strict_types=1);

use GouveaTech\Dashboards\CompactTimeline;
use GouveaTech\Dashboards\ContextualAssistant;
use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Dashboards\KpiCard;
use GouveaTech\Dashboards\LinkWidgetRenderer;
use GouveaTech\Dashboards\MetricTone;
use GouveaTech\Dashboards\OperationBand;
use GouveaTech\Dashboards\OperationMetric;
use GouveaTech\Dashboards\TimelineEntry;
use GouveaTech\Dashboards\Integration\UiLive\UiLiveFrameWidgetRenderer;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Ui;
use GouveaTech\UiLive\Frame\Frames;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($requestUri) ? $requestUri : '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$resources = $root . '/resources/';
$vendor = $root . '/vendor/gouveatech/';
$assetFiles = [
    '/dashboard.css' => [$resources . 'dashboard.css', 'text/css; charset=utf-8'],
    '/dashboard-widgets.mjs' => [$resources . 'dashboard-widgets.mjs', 'text/javascript; charset=utf-8'],
    '/browser-check.mjs' => [$root . '/tests/browser/check.mjs', 'text/javascript; charset=utf-8'],
    '/browser-fixture.css' => [$root . '/tests/browser/fixture.css', 'text/css; charset=utf-8'],
    '/no-intersection-observer.js' => [$root . '/tests/browser/no-intersection-observer.js', 'text/javascript; charset=utf-8'],
    '/ui-live.mjs' => [$vendor . 'ui-live/resources/js/ui-live.mjs', 'text/javascript; charset=utf-8'],
    '/ui-live.css' => [$vendor . 'ui-live/resources/css/gouveatech-ui-live.css', 'text/css; charset=utf-8'],
    '/ui.css' => [$vendor . 'ui/resources/css/gouveatech-ui.css', 'text/css; charset=utf-8'],
    '/design-system.css' => [$vendor . 'design-system/dist/gouveatech-design-system.css', 'text/css; charset=utf-8'],
];
if (isset($assetFiles[$path])) {
    [$file, $contentType] = $assetFiles[$path];
    if (!is_file($file)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $contentType);
    readfile($file);
    exit;
}

$nonce = base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'none'; script-src 'self' 'nonce-{$nonce}'; style-src 'self'; connect-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Content-Type: text/html; charset=utf-8');

if ($path === '/widgets/missing') {
    // A misconfigured endpoint: it answers the frame request with another frame ID.
    echo Frames::region('gt-dashboard-other', Element::render('p', Attributes::of([]), 'Wrong frame.'), ['label' => 'Other'])->toString();
    exit;
}

if ($path === '/widgets/orders' && isset($_SERVER['HTTP_X_GT_FRAME'])) {
    $frame = Frames::region('gt-dashboard-orders', Element::render('p', Attributes::of(['data-widget-loaded' => 'true']), 'Loaded synthetic widget.'), ['label' => 'Ordens recentes', 'tag' => 'section']);
    echo $frame->toString();
    exit;
}

$dashboard = new Dashboard(
    'Painel de demonstração',
    [
        new KpiCard('Ordens abertas', '24', 'Dados sintéticos.'),
        new KpiCard('Prazo médio', '3,2 dias'),
        new KpiCard('Revisões pendentes', '5'),
        new KpiCard('Entregas hoje', '12'),
    ],
    [new OperationBand('Produção', [
        new OperationMetric('Aguardando revisão', '3', MetricTone::Warning),
        new OperationMetric('Em produção', '12', MetricTone::Info),
        new OperationMetric('Concluídas', '8', MetricTone::Success),
        new OperationMetric('Bloqueadas', '1', MetricTone::Danger),
    ])],
    [new CompactTimeline('Atividade recente', [
        new TimelineEntry(new DateTimeImmutable('2026-12-25T14:00:00-03:00'), '14:00', 'Ordem liberada'),
        new TimelineEntry(new DateTimeImmutable('2026-12-25T13:00:00-03:00'), '13:00', 'Revisão iniciada'),
    ])],
    [new ContextualAssistant('Ajuda contextual', 'Consulte as definições do período de demonstração.', 'Abrir ajuda', '/help/dashboard')],
    [new DashboardWidget('orders', 'Ordens recentes', isset($_GET['mode']) && $_GET['mode'] === 'missing' ? '/widgets/missing' : '/widgets/orders', 'Carregadas pelo endpoint de teste.')],
);
$mode = isset($_GET['mode']) && is_string($_GET['mode']) ? $_GET['mode'] : 'layout';
// Layout runs use the default link renderer: a visible frame would load at once in real time.
$widgetRenderer = $mode === 'layout' ? new LinkWidgetRenderer() : new UiLiveFrameWidgetRenderer();
$dashboardHtml = (new DashboardRenderer())->render($dashboard, (new Ui())->scope(), $widgetRenderer);
$lazySpacer = in_array($mode, ['lazy', 'lazy-fallback'], true)
    ? Element::render('div', Attributes::of([])->withClass('browser-lazy-spacer'), 'Deferred loading fixture spacer.')
    : TrustedHtml::empty();
$content = $mode === 'hidden'
    ? Element::render('div', Attributes::of(['hidden' => true, 'id' => 'hidden-dashboard']), $dashboardHtml)
    : TrustedHtml::join($lazySpacer, $dashboardHtml);

$theme = isset($_GET['theme']) && $_GET['theme'] === 'dark' ? 'dark' : 'light';
echo '<!doctype html><html lang="pt-BR" data-gt-theme="' . $theme . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
echo '<link rel="stylesheet" href="/design-system.css"><link rel="stylesheet" href="/ui.css"><link rel="stylesheet" href="/ui-live.css"><link rel="stylesheet" href="/dashboard.css">';
if (in_array($mode, ['lazy', 'lazy-fallback'], true)) {
    echo '<link rel="stylesheet" href="/browser-fixture.css">';
}
if ($mode === 'lazy-fallback') {
    echo '<script src="/no-intersection-observer.js"></script>';
}
if (!isset($_GET['mode']) || $_GET['mode'] !== 'nojs') {
    echo '<script type="importmap" nonce="' . htmlspecialchars($nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">{"imports":{"gouveatech-ui-live/ui-live.mjs":"/ui-live.mjs"}}</script>';
    echo '<script type="module" src="/ui-live.mjs"></script><script type="module" src="/dashboard-widgets.mjs"></script><script type="module" src="/browser-check.mjs"></script>';
}
echo '</head><body><main>' . $content->toString() . '</main>';
echo '</body></html>';

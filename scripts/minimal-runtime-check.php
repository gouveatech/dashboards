<?php

declare(strict_types=1);

use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Ui\Ui;

require dirname(__DIR__) . '/vendor/autoload.php';

$html = (new DashboardRenderer())->render(
    new Dashboard('Painel mínimo', widgets: [new DashboardWidget('orders', 'Ordens', '/widgets/orders')]),
    (new Ui())->scope(),
)->toString();
if (!str_contains($html, 'href="/widgets/orders"') || str_contains($html, 'data-gt-frame=')) {
    fwrite(STDERR, "Minimal runtime did not keep the ordinary link fallback without UI Live.\n");
    exit(1);
}
fwrite(STDOUT, "Minimal runtime rendered the dashboard and local link without UI Live.\n");

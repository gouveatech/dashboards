<?php

declare(strict_types=1);

use GouveaTech\Dashboards\CompactTimeline;
use GouveaTech\Dashboards\ContextualAssistant;
use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Dashboards\KpiCard;
use GouveaTech\Dashboards\MetricTone;
use GouveaTech\Dashboards\OperationBand;
use GouveaTech\Dashboards\OperationMetric;
use GouveaTech\Dashboards\TimelineEntry;
use GouveaTech\Ui\Ui;

require dirname(__DIR__) . '/vendor/autoload.php';

$dashboard = new Dashboard(
    'Painel de laboratório',
    kpis: [
        new KpiCard('Ordens abertas', '24', 'Dados sintéticos, atualizados às 14:30.'),
        new KpiCard('Prazo médio', '3,2 dias', 'Período de demonstração.'),
        new KpiCard('Revisões pendentes', '5'),
        new KpiCard('Entrega hoje', '12'),
    ],
    operationBands: [new OperationBand('Produção', [
        new OperationMetric('Aguardando revisão', '3', MetricTone::Warning),
        new OperationMetric('Em produção', '12', MetricTone::Info),
        new OperationMetric('Concluídas', '8', MetricTone::Success),
    ])],
    timelines: [new CompactTimeline('Atividade recente', [
        new TimelineEntry(new DateTimeImmutable('2026-12-25T14:00:00-03:00'), '14:00', 'Ordem liberada', 'Equipe de demonstração.'),
        new TimelineEntry(new DateTimeImmutable('2026-12-25T13:20:00-03:00'), '13:20', 'Revisão iniciada'),
        new TimelineEntry(new DateTimeImmutable('2026-12-25T12:50:00-03:00'), '12:50', 'Material separado'),
    ])],
    assistants: [new ContextualAssistant('Sobre este painel', 'Os valores de exemplo são sintéticos e não representam um laboratório real.')],
    widgets: [new DashboardWidget('orders', 'Ordens recentes', '/dashboard/widgets/orders', 'A lista será carregada pelo endpoint autorizado da aplicação.')],
);

$html = (new DashboardRenderer())->render($dashboard, (new Ui())->scope())->toString();
if (!str_contains($html, 'class="gt-dashboard"') || !str_contains($html, 'gt-dashboard__kpi-value')) {
    throw new RuntimeException('The synthetic dashboard did not render its expected KPI content.');
}
fwrite(STDOUT, 'Rendered synthetic dashboard (' . strlen($html) . " bytes).\n");

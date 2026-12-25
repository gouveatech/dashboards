<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Tests\Unit;

use DateTimeImmutable;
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
use GouveaTech\Dashboards\Integration\UiLive\UiLiveFrameWidgetRenderer;
use GouveaTech\Ui\Exception\DuplicateIdException;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DashboardTest extends TestCase
{
    public function testRendersComposedDashboardWithEscapedDataAndAccessibleStructure(): void
    {
        $dashboard = new Dashboard(
            'Painel <Operação>',
            [new KpiCard('Ordens abertas', '24', 'Atualizado hoje & agora')],
            [new OperationBand('Laboratório', [new OperationMetric('Atrasadas', '2', MetricTone::Warning)])],
            [new CompactTimeline('Atividade recente', [new TimelineEntry(new DateTimeImmutable('2026-12-25T12:00:00-03:00'), '12:00', 'Ordem concluída')])],
            [new ContextualAssistant('Ajuda do painel', 'Consulte os dados sintéticos.')],
            [new DashboardWidget('sales', 'Vendas', '/widgets/sales?period=day', 'Resumo por período.')],
        );
        $scope = (new Ui())->scope();
        $html = (new DashboardRenderer())->render($dashboard, $scope, new UiLiveFrameWidgetRenderer())->toString();

        self::assertStringContainsString('Painel &lt;Operação&gt;', $html);
        self::assertStringContainsString('Atualizado hoje &amp; agora', $html);
        self::assertStringContainsString('aria-labelledby=', $html);
        self::assertStringContainsString('data-gt-frame="gt-dashboard-sales"', $html);
        self::assertStringContainsString('data-gt-frame-target="gt-dashboard-sales"', $html);
        self::assertStringContainsString('data-gt-controller="dashboard-widget"', $html);
        self::assertStringContainsString('datetime="2026-12-25T12:00:00-03:00"', $html);
        self::assertMatchesRegularExpression('/<details name="gtui-assistants-\d+" class="gt-dashboard__assistant">/', $html);
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<Painel', $html);
    }

    public function testRendersEmptyStatesWithoutRequiringJavaScript(): void
    {
        $html = (new DashboardRenderer())->render(new Dashboard('Painel'), (new Ui())->scope())->toString();

        self::assertStringContainsString('Nenhum indicador disponível', $html);
        self::assertStringContainsString('Nenhuma faixa de operação disponível', $html);
        self::assertStringContainsString('Nenhuma atividade recente disponível', $html);
        self::assertStringNotContainsString('data-gt-frame=', $html);
    }

    public function testEmptyTimelineUsesUiEmptyState(): void
    {
        $html = (new DashboardRenderer())->render(
            new Dashboard('Painel', timelines: [new CompactTimeline('Eventos', [])]),
            (new Ui())->scope(),
        )->toString();

        self::assertStringContainsString('Nenhuma atividade recente', $html);
        self::assertStringContainsString('gt-ui-empty', $html);
    }

    public function testOperationMetricsUseBoundedSemanticTones(): void
    {
        $html = (new DashboardRenderer())->render(new Dashboard('Painel', operationBands: [
            new OperationBand('Fila', [new OperationMetric('Em andamento', '4', MetricTone::Info)]),
        ]), (new Ui())->scope())->toString();

        self::assertStringContainsString('gt-dashboard__metric--info', $html);
    }

    public function testDashboardRejectsDuplicateWidgetIds(): void
    {
        $widget = new DashboardWidget('sales', 'Vendas', '/widgets/sales');

        $this->expectException(\InvalidArgumentException::class);
        new Dashboard('Painel', widgets: [$widget, $widget]);
    }

    public function testFrameIdsCannotCollideInsideOneUiRenderScope(): void
    {
        $renderer = new DashboardRenderer();
        $scope = (new Ui())->scope();
        $renderer->render(new Dashboard('Primeiro', widgets: [new DashboardWidget('sales', 'Vendas', '/widgets/sales')]), $scope, new UiLiveFrameWidgetRenderer());

        $this->expectException(DuplicateIdException::class);
        $renderer->render(new Dashboard('Segundo', widgets: [new DashboardWidget('sales', 'Vendas', '/widgets/sales')]), $scope, new UiLiveFrameWidgetRenderer());
    }

    public function testDashboardRejectsExcessiveWidgetCollections(): void
    {
        $widgets = [];
        for ($index = 0; $index < 13; $index++) {
            $widgets[] = new DashboardWidget('widget-' . $index, 'Widget ' . $index, '/widgets/' . $index);
        }
        $this->expectException(\InvalidArgumentException::class);
        new Dashboard('Painel', widgets: $widgets);
    }

    #[DataProvider('unsafePaths')]
    public function testWidgetRejectsExternalOrMalformedUrls(string $href): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DashboardWidget('sales', 'Vendas', $href);
    }

    /** @return iterable<string, array{string}> */
    public static function unsafePaths(): iterable
    {
        yield 'absolute external URL' => ['https://example.com/widget'];
        yield 'protocol relative URL' => ['//example.com/widget'];
        yield 'backslash path' => ['/\\example.com/widget'];
        yield 'fragment URL' => ['/widgets/sales#summary'];
        yield 'space' => ['/widgets/sales here'];
        yield 'control character' => ["/widgets/\r\nsales"];
        yield 'over limit' => ['/' . str_repeat('a', 2048)];
    }

    public function testAssistantLinkMustBeLocalAndPaired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ContextualAssistant('Ajuda', 'Texto', 'Abrir', 'https://example.com');
    }
}

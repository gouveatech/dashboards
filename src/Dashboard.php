<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;
use InvalidArgumentException;

/** Immutable dashboard definition. It stores display data only and performs no queries or tenant resolution. */
final class Dashboard
{
    /** @var list<KpiCard> */
    public readonly array $kpis;

    /** @var list<OperationBand> */
    public readonly array $operationBands;

    /** @var list<CompactTimeline> */
    public readonly array $timelines;

    /** @var list<ContextualAssistant> */
    public readonly array $assistants;

    /** @var list<DashboardWidget> */
    public readonly array $widgets;

    /**
     * @param list<KpiCard> $kpis
     * @param list<OperationBand> $operationBands
     * @param list<CompactTimeline> $timelines
     * @param list<ContextualAssistant> $assistants
     * @param list<DashboardWidget> $widgets
     */
    public function __construct(
        public readonly string $title,
        array $kpis = [],
        array $operationBands = [],
        array $timelines = [],
        array $assistants = [],
        array $widgets = [],
    ) {
        DashboardText::assert($title, 'Dashboard title', 200);
        /** @var list<KpiCard> $checkedKpis */
        $checkedKpis = DashboardText::listOf($kpis, KpiCard::class, 'Dashboard KPIs', 12);
        /** @var list<OperationBand> $checkedBands */
        $checkedBands = DashboardText::listOf($operationBands, OperationBand::class, 'Dashboard operation bands', 8);
        /** @var list<CompactTimeline> $checkedTimelines */
        $checkedTimelines = DashboardText::listOf($timelines, CompactTimeline::class, 'Dashboard timelines', 4);
        /** @var list<ContextualAssistant> $checkedAssistants */
        $checkedAssistants = DashboardText::listOf($assistants, ContextualAssistant::class, 'Dashboard assistants', 8);
        /** @var list<DashboardWidget> $checkedWidgets */
        $checkedWidgets = DashboardText::listOf($widgets, DashboardWidget::class, 'Dashboard widgets', 12);
        $ids = array_map(static fn (DashboardWidget $widget): string => $widget->id, $checkedWidgets);
        if (count(array_unique($ids)) !== count($ids)) {
            throw new InvalidArgumentException('Widget ids must be unique within a dashboard.');
        }
        $this->kpis = $checkedKpis;
        $this->operationBands = $checkedBands;
        $this->timelines = $checkedTimelines;
        $this->assistants = $checkedAssistants;
        $this->widgets = $checkedWidgets;
    }
}

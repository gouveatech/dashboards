<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** Composes dashboard display objects without querying data sources or keeping render state. */
final class DashboardRenderer
{
    public function render(
        Dashboard $dashboard,
        RenderScope $scope,
        ?WidgetRendererInterface $widgetRenderer = null,
    ): TrustedHtml {
        $titleId = $scope->id('dashboard-title');
        $parts = [Element::render('h1', Attributes::of(['id' => $titleId])->withClass('gt-dashboard__title'), $dashboard->title)];

        if ($dashboard->assistants !== []) {
            $assistants = [];
            $group = $scope->id('assistants');
            foreach ($dashboard->assistants as $assistant) {
                $assistants[] = $this->assistant($assistant, $group);
            }
            $parts[] = Element::render(
                'aside',
                Attributes::of(['aria-label' => 'Ajuda contextual'])->withClass('gt-dashboard__assistants'),
                TrustedHtml::join(...$assistants),
            );
        }

        $parts[] = $this->kpiSection($dashboard->kpis, $scope);
        $parts[] = $this->operationSection($dashboard->operationBands, $scope);
        $parts[] = $this->timelineSection($dashboard->timelines, $scope);
        if ($dashboard->widgets !== []) {
            $parts[] = $this->widgetSection($dashboard->widgets, $scope, $widgetRenderer ?? new LinkWidgetRenderer());
        }

        return Element::render(
            'section',
            Attributes::of(['aria-labelledby' => $titleId])->withClass('gt-dashboard'),
            TrustedHtml::join(...$parts),
        );
    }

    /** @param list<KpiCard> $kpis */
    private function kpiSection(array $kpis, RenderScope $scope): TrustedHtml
    {
        if ($kpis === []) {
            return $this->emptySection('Indicadores', 'Nenhum indicador disponível', $scope);
        }
        $headingId = $scope->id('kpis-title');
        $cards = [Element::render('h2', Attributes::of(['id' => $headingId])->withClass('gt-visually-hidden'), 'Indicadores')];
        $renderer = new KpiCardRenderer();
        foreach ($kpis as $kpi) {
            $cards[] = $renderer->render($kpi, $scope);
        }

        return Element::render(
            'section',
            Attributes::of(['aria-labelledby' => $headingId])->withClass('gt-dashboard__kpis'),
            TrustedHtml::join(...$cards),
        );
    }

    /** @param list<OperationBand> $bands */
    private function operationSection(array $bands, RenderScope $scope): TrustedHtml
    {
        $headingId = $scope->id('operations-title');
        if ($bands === []) {
            return Element::render(
                'section',
                Attributes::of(['aria-labelledby' => $headingId])->withClass('gt-dashboard__operations'),
                TrustedHtml::join(
                    Element::render('h2', Attributes::of(['id' => $headingId]), 'Faixas de operação'),
                    $this->emptyState('Nenhuma faixa de operação disponível', $scope),
                ),
            );
        }

        $rendered = [];
        foreach ($bands as $band) {
            $bandId = $scope->id('operation-band');
            $metrics = [];
            foreach ($band->metrics as $metric) {
                $metrics[] = Element::render('li', Attributes::of([])->withClass('gt-dashboard__metric', 'gt-dashboard__metric--' . $metric->tone->value), TrustedHtml::join(
                    Element::render('span', Attributes::of([])->withClass('gt-dashboard__metric-label'), $metric->label),
                    Element::render('strong', Attributes::of([])->withClass('gt-dashboard__metric-value'), $metric->value),
                ));
            }
            $rendered[] = Element::render('section', Attributes::of(['aria-labelledby' => $bandId])->withClass('gt-dashboard__band'), TrustedHtml::join(
                Element::render('h3', Attributes::of(['id' => $bandId]), $band->title),
                Element::render('ul', Attributes::of([])->withClass('gt-dashboard__metrics'), TrustedHtml::join(...$metrics)),
            ));
        }

        return Element::render(
            'section',
            Attributes::of(['aria-labelledby' => $headingId])->withClass('gt-dashboard__operations'),
            TrustedHtml::join(
                Element::render('h2', Attributes::of(['id' => $headingId]), 'Faixas de operação'),
                Element::render('div', Attributes::of([])->withClass('gt-dashboard__bands'), TrustedHtml::join(...$rendered)),
            ),
        );
    }

    /** @param list<CompactTimeline> $timelines */
    private function timelineSection(array $timelines, RenderScope $scope): TrustedHtml
    {
        if ($timelines === []) {
            return $this->emptySection('Timeline', 'Nenhuma atividade recente disponível', $scope);
        }
        $rendered = [];
        foreach ($timelines as $timeline) {
            $timelineId = $scope->id('timeline');
            $items = [];
            foreach ($timeline->entries as $entry) {
                $content = [
                    Element::render('time', Attributes::of(['datetime' => $entry->occurredAt->format(DATE_ATOM)])->withClass('gt-dashboard__timeline-time'), $entry->whenLabel),
                    Element::render('span', Attributes::of([])->withClass('gt-dashboard__timeline-label'), $entry->label),
                ];
                if ($entry->detail !== null) {
                    $content[] = Element::render('span', Attributes::of([])->withClass('gt-dashboard__timeline-detail'), $entry->detail);
                }
                $items[] = Element::render('li', Attributes::of([])->withClass('gt-dashboard__timeline-item'), TrustedHtml::join(...$content));
            }
            $body = $items === []
                ? $this->emptyState('Nenhuma atividade recente', $scope)
                : Element::render('ol', Attributes::of([])->withClass('gt-dashboard__timeline-list'), TrustedHtml::join(...$items));
            $rendered[] = Element::render('section', Attributes::of(['aria-labelledby' => $timelineId])->withClass('gt-dashboard__timeline'), TrustedHtml::join(
                Element::render('h2', Attributes::of(['id' => $timelineId]), $timeline->title),
                $body,
            ));
        }

        return Element::render(
            'div',
            Attributes::of([])->withClass('gt-dashboard__timelines'),
            TrustedHtml::join(...$rendered),
        );
    }

    /** @param list<DashboardWidget> $widgets */
    private function widgetSection(array $widgets, RenderScope $scope, WidgetRendererInterface $renderer): TrustedHtml
    {
        $headingId = $scope->id('widgets-title');
        $rendered = [];
        foreach ($widgets as $widget) {
            $widgetId = $scope->id('widget-title');
            $parts = [Element::render('h3', Attributes::of(['id' => $widgetId]), $widget->title)];
            if ($widget->description !== null) {
                $parts[] = Element::render('p', Attributes::of([])->withClass('gt-dashboard__widget-description'), $widget->description);
            }
            $parts[] = $renderer->render($widget, $scope);
            $rendered[] = Element::render('article', Attributes::of(['aria-labelledby' => $widgetId])->withClass('gt-dashboard__widget'), TrustedHtml::join(...$parts));
        }

        return Element::render(
            'section',
            Attributes::of(['aria-labelledby' => $headingId])->withClass('gt-dashboard__widgets'),
            TrustedHtml::join(
                Element::render('h2', Attributes::of(['id' => $headingId]), 'Widgets'),
                TrustedHtml::join(...$rendered),
            ),
        );
    }

    private function assistant(ContextualAssistant $assistant, string $group): TrustedHtml
    {
        $parts = [Element::render('summary', Attributes::of([]), $assistant->title)];
        $body = [Element::render('p', Attributes::of([]), $assistant->body)];
        if ($assistant->linkLabel !== null && $assistant->linkHref !== null) {
            $body[] = Element::render('a', Attributes::of(['href' => $assistant->linkHref])->withClass('gt-dashboard__assistant-link'), $assistant->linkLabel);
        }
        $parts[] = Element::render('div', Attributes::of([])->withClass('gt-dashboard__assistant-body'), TrustedHtml::join(...$body));

        return Element::render('details', Attributes::of(['name' => $group])->withClass('gt-dashboard__assistant'), TrustedHtml::join(...$parts));
    }

    private function emptySection(string $label, string $message, RenderScope $scope): TrustedHtml
    {
        $headingId = $scope->id('empty-section');
        return Element::render('section', Attributes::of(['aria-labelledby' => $headingId])->withClass('gt-dashboard__empty-section'), TrustedHtml::join(
            Element::render('h2', Attributes::of(['id' => $headingId]), $label),
            $this->emptyState($message, $scope),
        ));
    }

    private function emptyState(string $title, RenderScope $scope): TrustedHtml
    {
        return $scope->render('empty-state', ['title' => $title, 'headingLevel' => 3]);
    }
}

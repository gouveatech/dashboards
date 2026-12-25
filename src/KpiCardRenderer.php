<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** Composes the UI package's card component with dashboard KPI text. */
final class KpiCardRenderer
{
    public function render(KpiCard $kpi, RenderScope $scope): TrustedHtml
    {
        $parts = [Element::render('p', Attributes::of([])->withClass('gt-dashboard__kpi-value'), $kpi->value)];
        if ($kpi->context !== null) {
            $parts[] = Element::render('p', Attributes::of([])->withClass('gt-dashboard__kpi-context'), $kpi->context);
        }

        return $scope->render('card', [
            'tag' => 'article',
            'title' => $kpi->label,
            'headingLevel' => 3,
            'attributes' => ['class' => 'gt-dashboard__kpi'],
        ], ['content' => TrustedHtml::join(...$parts)]);
    }
}

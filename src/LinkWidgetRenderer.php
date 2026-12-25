<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** No-JavaScript fallback: a normal same-origin link opens the widget route. */
final class LinkWidgetRenderer implements WidgetRendererInterface
{
    public function render(DashboardWidget $widget, RenderScope $scope): TrustedHtml
    {
        return Element::render(
            'a',
            Attributes::of(['href' => $widget->href])->withClass('gt-dashboard__widget-link'),
            'Abrir widget',
        );
    }
}

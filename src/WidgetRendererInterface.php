<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** Renders one widget body using the caller's per-page UI scope. */
interface WidgetRendererInterface
{
    public function render(DashboardWidget $widget, RenderScope $scope): TrustedHtml;
}

<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Integration\UiLive;

use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Dashboards\WidgetRendererInterface;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\UiLive\Frame\Frames;

/** Optional UI Live renderer. Each widget has its own same-origin Frame and a no-JavaScript link. */
final class UiLiveFrameWidgetRenderer implements WidgetRendererInterface
{
    public function render(DashboardWidget $widget, RenderScope $scope): TrustedHtml
    {
        $frameId = $widget->frameId();
        $scope->claimId($frameId);
        $link = Element::render('a', Attributes::of([
            'href' => $widget->href,
            'data-gt-frame-target' => $frameId,
            'data-gt-dashboard-load' => '',
        ])->withClass('gt-dashboard__widget-link'), 'Carregar widget');
        $placeholder = TrustedHtml::join(
            Element::render('p', Attributes::of([])->withClass('gt-dashboard__widget-placeholder'), 'O conteúdo será carregado quando este widget aparecer na tela.'),
            $link,
        );
        $frame = Frames::region($frameId, $placeholder, ['label' => $widget->title, 'tag' => 'section']);

        return Element::render('div', Attributes::of([
            'data-gt-controller' => 'dashboard-widget',
            'data-gt-dashboard-frame' => $frameId,
        ])->withClass('gt-dashboard__lazy-widget'), $frame);
    }
}

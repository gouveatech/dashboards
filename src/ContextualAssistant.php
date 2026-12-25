<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;

/** A keyboard-operable contextual disclosure. It contains explanatory text, not an AI service. */
final class ContextualAssistant
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $linkLabel = null,
        public readonly ?string $linkHref = null,
    ) {
        DashboardText::assert($title, 'Assistant title', 120);
        DashboardText::assert($body, 'Assistant body', 1200);
        if (($linkLabel === null) !== ($linkHref === null)) {
            throw new \InvalidArgumentException('Assistant link label and URL must be supplied together.');
        }
        if ($linkLabel !== null && $linkHref !== null) {
            DashboardText::assert($linkLabel, 'Assistant link label', 120);
            DashboardWidget::assertLocalPath($linkHref, 'Assistant URL');
        }
    }
}

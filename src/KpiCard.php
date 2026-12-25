<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;

/** Display-ready KPI data. The application owns queries, arithmetic, currency and locale formatting. */
final class KpiCard
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly ?string $context = null,
    ) {
        DashboardText::assert($label, 'KPI label', 160);
        DashboardText::assert($value, 'KPI value', 120);
        if ($context !== null) {
            DashboardText::assert($context, 'KPI context', 300);
        }
    }
}

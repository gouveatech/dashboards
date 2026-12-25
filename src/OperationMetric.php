<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;

/** One precomputed status value in an operation band. */
final class OperationMetric
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly MetricTone $tone = MetricTone::Neutral,
    ) {
        DashboardText::assert($label, 'Operation metric label', 120);
        DashboardText::assert($value, 'Operation metric value', 80);
    }
}

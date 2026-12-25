<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;
use InvalidArgumentException;

/** A compact group of precomputed operational measures. */
final class OperationBand
{
    /** @var list<OperationMetric> */
    public readonly array $metrics;

    /** @param list<OperationMetric> $metrics */
    public function __construct(public readonly string $title, array $metrics)
    {
        DashboardText::assert($title, 'Operation band title', 160);
        if ($metrics === []) {
            throw new InvalidArgumentException('An operation band must contain at least one metric.');
        }
        /** @var list<OperationMetric> $checked */
        $checked = DashboardText::listOf($metrics, OperationMetric::class, 'Operation band metrics', 12);
        $this->metrics = $checked;
    }
}

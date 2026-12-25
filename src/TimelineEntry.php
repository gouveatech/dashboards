<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;
use DateTimeImmutable;

/** A timeline point with an immutable instant and application-formatted visible time. */
final class TimelineEntry
{
    public function __construct(
        public readonly DateTimeImmutable $occurredAt,
        public readonly string $whenLabel,
        public readonly string $label,
        public readonly ?string $detail = null,
    ) {
        $year = (int) $occurredAt->format('Y');
        if ($year < 1 || $year > 9999) {
            throw new \InvalidArgumentException('Timeline instants must fall within the years 0001-9999.');
        }
        DashboardText::assert($whenLabel, 'Timeline time label', 80);
        DashboardText::assert($label, 'Timeline label', 200);
        if ($detail !== null) {
            DashboardText::assert($detail, 'Timeline detail', 300);
        }
    }
}

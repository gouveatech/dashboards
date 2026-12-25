<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;

/** A bounded, display-only event timeline; it does not calculate calendar ranges or load records. */
final class CompactTimeline
{
    /** @var list<TimelineEntry> */
    public readonly array $entries;

    /** @param list<TimelineEntry> $entries */
    public function __construct(public readonly string $title, array $entries)
    {
        DashboardText::assert($title, 'Timeline title', 160);
        /** @var list<TimelineEntry> $checked */
        $checked = DashboardText::listOf($entries, TimelineEntry::class, 'Timeline entries', 25);
        $this->entries = $checked;
    }
}

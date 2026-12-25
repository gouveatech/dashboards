<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

/** Semantic status pairs map to existing Design System tokens. */
enum MetricTone: string
{
    case Neutral = 'neutral';
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
}

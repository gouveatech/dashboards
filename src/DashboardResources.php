<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use RuntimeException;

/** Paths used by the optional Assets integrations. */
final class DashboardResources
{
    public const STYLESHEET = 'dashboard.css';
    public const WIDGETS_MODULE = 'dashboard-widgets.mjs';

    private function __construct()
    {
    }

    public static function root(): string
    {
        $root = dirname(__DIR__) . '/resources';
        if (!is_dir($root)) {
            throw new RuntimeException('Dashboard resources are unavailable.');
        }

        return $root;
    }
}

<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Integration\UiLive;

use GouveaTech\Assets\AssetCatalog;
use GouveaTech\Assets\AssetDefinition;
use GouveaTech\Assets\AssetType;
use GouveaTech\Dashboards\DashboardResources;

/** Optional Assets catalog for the external UI Live visibility controller module. */
final class UiLiveDashboardAssets
{
    private function __construct()
    {
    }

    public static function sourceRoot(): string
    {
        return DashboardResources::root();
    }

    /** @return list<AssetDefinition> */
    public static function definitions(string $prefix = 'gouveatech-dashboard', bool $minify = false): array
    {
        AssetDefinition::assertName($prefix);

        return [new AssetDefinition($prefix . '/dashboard-widgets.mjs', DashboardResources::WIDGETS_MODULE, AssetType::JavaScript, [], $minify)];
    }

    public static function catalog(string $prefix = 'gouveatech-dashboard', bool $minify = false): AssetCatalog
    {
        $catalog = new AssetCatalog();
        foreach (self::definitions($prefix, $minify) as $definition) {
            $catalog->add($definition);
        }

        return $catalog;
    }
}

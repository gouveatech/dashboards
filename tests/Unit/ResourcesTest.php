<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Tests\Unit;

use GouveaTech\Assets\AssetCompiler;
use GouveaTech\Dashboards\DashboardResources;
use GouveaTech\Dashboards\Integration\Assets\DashboardAssets;
use GouveaTech\Dashboards\Integration\UiLive\UiLiveDashboardAssets;
use PHPUnit\Framework\TestCase;

final class ResourcesTest extends TestCase
{
    public function testAssetDefinitionsAreSeparatedByOptionalRuntime(): void
    {
        $styles = DashboardAssets::definitions();
        $runtime = UiLiveDashboardAssets::definitions();

        self::assertCount(1, $styles);
        self::assertSame('gouveatech-dashboard/dashboard.css', $styles[0]->name);
        self::assertCount(1, $runtime);
        self::assertSame('gouveatech-dashboard/dashboard-widgets.mjs', $runtime[0]->name);
        self::assertFileExists(DashboardResources::root() . DIRECTORY_SEPARATOR . DashboardResources::STYLESHEET);
        self::assertFileExists(DashboardResources::root() . DIRECTORY_SEPARATOR . DashboardResources::WIDGETS_MODULE);

        $compiler = new AssetCompiler(DashboardResources::root());
        self::assertSame('gouveatech-dashboard/dashboard.css', $compiler->compile(DashboardAssets::catalog())->all()[0]->record->name);
        self::assertSame('gouveatech-dashboard/dashboard-widgets.mjs', $compiler->compile(UiLiveDashboardAssets::catalog())->all()[0]->record->name);
    }
}

<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Tests\Unit;

use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use GouveaTech\Dashboards\CompactTimeline;
use GouveaTech\Dashboards\ContextualAssistant;
use GouveaTech\Dashboards\Dashboard;
use GouveaTech\Dashboards\DashboardRenderer;
use GouveaTech\Dashboards\DashboardResources;
use GouveaTech\Dashboards\DashboardWidget;
use GouveaTech\Dashboards\Integration\UiLive\UiLiveFrameWidgetRenderer;
use GouveaTech\Dashboards\KpiCard;
use GouveaTech\Dashboards\MetricTone;
use GouveaTech\Dashboards\OperationBand;
use GouveaTech\Dashboards\OperationMetric;
use GouveaTech\Dashboards\TimelineEntry;
use GouveaTech\Ui\Ui;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Regressions for the independent audit GT-FRAMEWORK-065; each one fails on the P1 commit bf252f3. */
final class AuditRegressionTest extends TestCase
{
    /** A1: C1 control characters were accepted in display text and in local URLs. */
    #[DataProvider('c1Controls')]
    public function testC1ControlCharactersAreRejectedInTextAndUrls(string $control): void
    {
        $rejected = 0;
        foreach ([
            static fn () => new KpiCard('Ordens' . $control, '24'),
            static fn () => new DashboardWidget('sales', 'Vendas' . $control, '/widgets/sales'),
            static fn () => new ContextualAssistant('Ajuda', 'Texto' . $control),
            static fn () => new DashboardWidget('sales', 'Vendas', '/widgets/' . $control . 'sales'),
        ] as $factory) {
            try {
                $factory();
            } catch (InvalidArgumentException) {
                $rejected++;
            }
        }
        self::assertSame(4, $rejected);
    }

    /** @return iterable<string, array{string}> */
    public static function c1Controls(): iterable
    {
        yield 'U+0080' => ["\u{80}"];
        yield 'U+0085 next line' => ["\u{85}"];
        yield 'U+009B control sequence introducer' => ["\u{9B}"];
        yield 'U+009F' => ["\u{9F}"];
    }

    /** A2: text made only of spaces or invisible characters produced unnamed headings and regions. */
    #[DataProvider('blankTexts')]
    public function testBlankRequiredTextIsRejected(string $blank): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DashboardWidget('sales', $blank, '/widgets/sales');
    }

    /** @return iterable<string, array{string}> */
    public static function blankTexts(): iterable
    {
        yield 'spaces' => ['   '];
        yield 'tab and newline' => ["\t\n"];
        yield 'no-break and ideographic spaces' => ["\u{A0}\u{3000}"];
        yield 'zero-width characters' => ["\u{200B}\u{FEFF}"];
    }

    public function testTextWithVisibleCharactersAroundSpacesIsAccepted(): void
    {
        self::assertSame(' Ordens ', (new KpiCard(' Ordens ', ' 24 '))->label);
    }

    /** A3: instants outside 0001-9999 rendered invalid HTML datetime values. */
    #[DataProvider('outOfRangeYears')]
    public function testTimelineRejectsYearsWithoutValidHtmlDatetime(string $instant): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TimelineEntry(new DateTimeImmutable($instant), 'agora', 'Evento');
    }

    /** @return iterable<string, array{string}> */
    public static function outOfRangeYears(): iterable
    {
        yield 'year zero' => ['0000-06-01T00:00:00+00:00'];
        yield 'negative year' => ['-0001-01-01T00:00:00+00:00'];
        yield 'five-digit year' => ['@' . (string) (253402300800 + 86400)];
    }

    public function testTimelineAcceptsTheValidYearBoundaries(): void
    {
        $html = $this->render(new Dashboard('Painel', timelines: [new CompactTimeline('Atividade', [
            new TimelineEntry(new DateTimeImmutable('0001-01-01T00:00:00+00:00'), 'início', 'Primeiro'),
            new TimelineEntry(new DateTimeImmutable('9999-12-31T23:59:59+00:00'), 'fim', 'Último'),
        ])]));
        self::assertStringContainsString('datetime="0001-01-01T00:00:00+00:00"', $html);
        self::assertStringContainsString('datetime="9999-12-31T23:59:59+00:00"', $html);
    }

    /** A4: KPI cards (h3) followed the dashboard title (h1) without an h2. */
    public function testHeadingLevelsNeverSkipAndKpisHaveANamedSection(): void
    {
        $xpath = $this->xpath($this->render($this->fullDashboard()));
        $levels = [];
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') ?: [] as $heading) {
            $levels[] = (int) substr($heading->nodeName, 1);
        }
        foreach ($levels as $index => $level) {
            if ($index > 0) {
                self::assertLessThanOrEqual($levels[$index - 1] + 1, $level, 'Heading levels: ' . implode(',', $levels));
            }
        }
        $headings = $xpath->query('//section[contains(@class,"gt-dashboard__kpis")]/h2');
        $kpiHeading = $headings === false ? null : $headings->item(0);
        self::assertInstanceOf(DOMElement::class, $kpiHeading);
        self::assertSame('Indicadores', $kpiHeading->textContent);
        self::assertStringContainsString('gt-visually-hidden', $kpiHeading->getAttribute('class'));
    }

    /** A5: open help panels overlapped each other; they now form one exclusive disclosure group per dashboard. */
    public function testAssistantsFormOneExclusiveGroupPerRender(): void
    {
        $assistants = [new ContextualAssistant('Ajuda A', 'Texto A'), new ContextualAssistant('Ajuda B', 'Texto B')];
        $scope = (new Ui())->scope();
        $first = $this->xpath((new DashboardRenderer())->render(new Dashboard('Um', assistants: $assistants), $scope)->toString());
        $second = $this->xpath((new DashboardRenderer())->render(new Dashboard('Dois', assistants: $assistants), $scope)->toString());
        $names = static function (DOMXPath $xpath): array {
            $values = [];
            foreach ($xpath->query('//details') ?: [] as $details) {
                if ($details instanceof DOMElement) {
                    $values[] = $details->getAttribute('name');
                }
            }

            return $values;
        };
        self::assertCount(1, array_unique($names($first)));
        self::assertNotSame('', $names($first)[0]);
        self::assertNotSame($names($first)[0], $names($second)[0]);
    }

    /** A6: the help panel was anchored to the inline end of each summary and escaped the viewport. */
    public function testHelpPanelIsAnchoredInsideTheAssistantsContainer(): void
    {
        $css = $this->resource(DashboardResources::STYLESHEET);
        self::assertMatchesRegularExpression('/\.gt-dashboard__assistants \{[^}]*position: relative;/', $css);
        self::assertMatchesRegularExpression('/\.gt-dashboard__assistant-body \{[^}]*inset-inline-start: 0;[^}]*max-inline-size: min\(28rem, 100%\);/', $css);
        self::assertDoesNotMatchRegularExpression('/\.gt-dashboard__assistant-body \{[^}]*inset-inline-end/', $css);
    }

    /** A7 and A8: automatic loading followed UI Live link semantics, including full navigation, and loaded hidden widgets. */
    public function testAutomaticLoadNeverClicksTheLinkAndSkipsUnrenderedWidgets(): void
    {
        $module = $this->resource(DashboardResources::WIDGETS_MODULE);
        self::assertStringNotContainsString('.click()', $module);
        self::assertStringNotContainsString('location.assign', $module);
        self::assertStringNotContainsString('location.href =', $module);
        self::assertStringContainsString("'X-GT-Frame': frame.id", $module);
        self::assertStringContainsString("mode: 'same-origin'", $module);
        self::assertStringContainsString('checkVisibility', $module);
        self::assertStringContainsString("response.headers.has('X-GT-Visit')", $module);
    }

    /** A9: without the UI Live runtime the placeholder promised an automatic load that never happens. */
    public function testPlaceholderIsHiddenWithoutTheRuntime(): void
    {
        self::assertStringContainsString(':root:not(.gt-live-js) .gt-dashboard__widget-placeholder', $this->resource(DashboardResources::STYLESHEET));
    }

    public function testEveryDocumentedLimitAcceptsItsMaximumAndRejectsOneMore(): void
    {
        $text = static fn (int $bytes): string => str_repeat('<', $bytes);
        $metric = static fn (): OperationMetric => new OperationMetric($text(120), $text(80), MetricTone::Danger);
        $entry = static fn (): TimelineEntry => new TimelineEntry(new DateTimeImmutable('2026-12-25T12:00:00-03:00'), $text(80), $text(200), $text(300));
        $kpis = array_fill(0, 12, new KpiCard($text(160), $text(120), $text(300)));
        $bands = array_fill(0, 8, new OperationBand($text(160), array_map($metric, range(1, 12))));
        $timelines = array_fill(0, 4, new CompactTimeline($text(160), array_map($entry, range(1, 25))));
        $assistants = array_fill(0, 8, new ContextualAssistant($text(120), $text(1200), $text(120), '/' . str_repeat('a', 2047)));
        $widgets = [];
        for ($index = 0; $index < 12; $index++) {
            $widgets[] = new DashboardWidget('w' . $index, $text(160), '/' . str_repeat('a', 2047), $text(300));
        }
        $dashboard = new Dashboard($text(200), $kpis, $bands, $timelines, $assistants, $widgets);
        $html = (new DashboardRenderer())->render($dashboard, (new Ui())->scope(), new UiLiveFrameWidgetRenderer())->toString();
        self::assertLessThan(512 * 1024, strlen($html));
        self::assertStringNotContainsString('<<', $html);

        $tooMany = [
            static fn () => new Dashboard('P', array_fill(0, 13, $kpis[0])),
            static fn () => new Dashboard('P', operationBands: array_fill(0, 9, $bands[0])),
            static fn () => new OperationBand('B', array_map($metric, range(1, 13))),
            static fn () => new Dashboard('P', timelines: array_fill(0, 5, $timelines[0])),
            static fn () => new CompactTimeline('T', array_map($entry, range(1, 26))),
            static fn () => new Dashboard('P', assistants: array_fill(0, 9, $assistants[0])),
            static fn () => new KpiCard($text(161), '1'),
            static fn () => new ContextualAssistant('A', $text(1201)),
        ];
        $rejected = 0;
        foreach ($tooMany as $factory) {
            try {
                $factory();
            } catch (InvalidArgumentException) {
                $rejected++;
            }
        }
        self::assertSame(count($tooMany), $rejected);
    }

    public function testConsecutiveRendersWithFreshScopesAreIdenticalAndIndependent(): void
    {
        $dashboard = $this->fullDashboard();
        self::assertSame($this->render($dashboard), $this->render($dashboard));
    }

    private function fullDashboard(): Dashboard
    {
        return new Dashboard(
            'Painel',
            [new KpiCard('Ordens', '24', 'Hoje')],
            [new OperationBand('Produção', [new OperationMetric('Em produção', '12', MetricTone::Info)])],
            [new CompactTimeline('Atividade', [new TimelineEntry(new DateTimeImmutable('2026-12-25T12:00:00-03:00'), '12:00', 'Liberada')])],
            [new ContextualAssistant('Ajuda', 'Texto', 'Abrir', '/ajuda')],
            [new DashboardWidget('sales', 'Vendas', '/widgets/sales', 'Resumo')],
        );
    }

    private function render(Dashboard $dashboard): string
    {
        return (new DashboardRenderer())->render($dashboard, (new Ui())->scope(), new UiLiveFrameWidgetRenderer())->toString();
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML('<?xml encoding="UTF-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING));

        return new DOMXPath($document);
    }

    private function resource(string $name): string
    {
        return (string) file_get_contents(DashboardResources::root() . DIRECTORY_SEPARATOR . $name);
    }
}

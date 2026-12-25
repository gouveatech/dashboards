<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards;

use GouveaTech\Dashboards\Internal\DashboardText;
use InvalidArgumentException;

/** A same-origin endpoint rendered into a bounded dashboard widget slot. */
final class DashboardWidget
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $href,
        public readonly ?string $description = null,
    ) {
        if (preg_match('/\A[a-z][a-z0-9_-]{0,47}\z/D', $id) !== 1) {
            throw new InvalidArgumentException('Widget ids must be short lowercase identifiers.');
        }
        DashboardText::assert($title, 'Widget title', 160);
        self::assertLocalPath($href, 'Widget URL');
        if ($description !== null) {
            DashboardText::assert($description, 'Widget description', 300);
        }
    }

    public function frameId(): string
    {
        return 'gt-dashboard-' . $this->id;
    }

    public static function assertLocalPath(string $path, string $field = 'Widget URL'): void
    {
        if (strlen($path) > 2048 || preg_match('//u', $path) !== 1
            || preg_match('/[\x00-\x20\x7f\\\\]/', $path) === 1
            || preg_match('/[\x{80}-\x{9f}]/u', $path) === 1
            || preg_match('/\A\/(?![\/\\\\])[^?#]*(?:\?[^#]*)?\z/D', $path) !== 1
            || str_contains($path, '#')
        ) {
            throw new InvalidArgumentException($field . ' must be a bounded same-origin absolute path.');
        }
    }
}

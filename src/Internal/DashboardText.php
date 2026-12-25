<?php

declare(strict_types=1);

namespace GouveaTech\Dashboards\Internal;

use InvalidArgumentException;

/** Shared bounds for display text. Business formatting and locale remain application concerns. */
final class DashboardText
{
    private function __construct()
    {
    }

    public static function assert(string $value, string $field, int $maxBytes, bool $allowEmpty = false): void
    {
        if ((!$allowEmpty && $value === '') || preg_match('//u', $value) !== 1
            || strlen($value) > $maxBytes
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value) === 1
            || preg_match('/[\x{80}-\x{9f}]/u', $value) === 1
            || (!$allowEmpty && preg_match('/\A[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]*\z/u', $value) === 1)
        ) {
            throw new InvalidArgumentException($field . ' must be valid, bounded UTF-8 text without control characters.');
        }
    }

    /**
     * @param array<mixed> $items
     * @return list<object>
     */
    public static function listOf(array $items, string $type, string $field, int $maxItems): array
    {
        if (!array_is_list($items) || count($items) > $maxItems) {
            throw new InvalidArgumentException($field . ' must be a list with no more than ' . $maxItems . ' items.');
        }
        foreach ($items as $item) {
            if (!$item instanceof $type) {
                throw new InvalidArgumentException($field . ' contains an item of the wrong type.');
            }
        }

        /** @var list<object> $items */
        return $items;
    }
}

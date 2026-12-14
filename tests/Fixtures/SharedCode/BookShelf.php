<?php

declare(strict_types=1);

namespace Tests\Fixtures\SharedCode;

/**
 * Finds one of what it holds.
 */
final readonly class BookShelf
{
    public function widest(array $items): object|null
    {
        $found = null;

        foreach ($items as $item) {
            if ($item->isHidden() || $item->width === 0) {
                continue;
            }

            if ($found === null || $item->width > $found->width) {
                $found = $item;
            }
        }

        return $found?->copy(static fn (int $size): int => $size * 2);
    }
}

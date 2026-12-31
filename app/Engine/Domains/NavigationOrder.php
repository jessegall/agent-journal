<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\NavigationExtension;
use Override;

/**
 * The order the journal gives the pages of all domains: by their section, then by their place in it; a group goes last.
 */
final readonly class NavigationOrder implements NavigationExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrange(Navigation $navigation): Navigation
    {
        $entries = $navigation->entries;

        usort($entries, self::compareEntries(...));

        return Navigation::of(...$entries);
    }

    /**
     * The order of two entries.
     */
    private static function compareEntries(NavigationEntry $first, NavigationEntry $second): int
    {
        return self::positionOf($first)->compareTo(self::positionOf($second));
    }

    /**
     * Where an entry stands: its section's order, then its place within the section.
     *
     * @param  NavigationEntry  $entry
     * @return NavigationPosition
     */
    private static function positionOf(NavigationEntry $entry): NavigationPosition
    {
        if ($entry instanceof NavigationItem) {
            return new NavigationPosition($entry->section->order(), $entry->position);
        }

        return new NavigationPosition(PHP_INT_MAX, 0);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use InvalidArgumentException;

/**
 * A row of the side navigation that opens one record: its label and icon, the route with the values of its address, what
 * stands behind the label, and the rows that fold open under it.
 */
final class NavigationRow extends JournalDto
{
    /**
     * The most rows of one source the navigation shows; the rows under a row have no limit.
     */
    public const int LIMIT = 20;

    /**
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $routeName
     * @param  array<string, string>  $parameters  the values of the address, by their names in the route
     * @param  Option<int>  $count  the number behind the label, which shows nothing when it is 0
     * @param  list<NavigationRow>  $rows  the rows under this one, which fold open; they hold no rows of their own
     * @param  Option<NavigationMark>  $mark
     * @param  Option<string>  $hint  what the mark and the number mean in words, shown on hover and read aloud
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $routeName,
        public readonly array $parameters = [],
        public readonly Option $count = new None(),
        public readonly array $rows = [],
        public readonly Option $mark = new None(),
        public readonly Option $hint = new None(),
    ) {
        if (array_any($rows, static fn (self $row): bool => $row->rows !== [])) {
            throw new InvalidArgumentException("The rows under {$label} hold rows of their own: one level is all.");
        }
    }
}

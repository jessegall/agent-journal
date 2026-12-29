<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * A row of the side navigation that opens one record: its label and icon, the route with the values of its address, and
 * a number behind it.
 */
final class NavigationRow extends JournalDto
{
    /**
     * The most rows of one source the navigation shows.
     */
    public const int LIMIT = 20;

    /**
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $routeName
     * @param  array<string, string>  $parameters  the values of the address, by their names in the route
     * @param  Option<int>  $count  the number behind the label
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $routeName,
        public readonly array $parameters = [],
        public readonly Option $count = new None(),
    ) {}
}

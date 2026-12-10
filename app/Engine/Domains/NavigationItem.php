<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Http\Enums\Icon;

/**
 * One page in the side navigation: the name of its route, its label, its icon and the pages under it.
 */
final readonly class NavigationItem implements NavigationEntry
{
    /**
     * @param  list<NavigationItem>  $children
     */
    public function __construct(
        public string $routeName,
        public string $label,
        public Icon $icon,
        public array $children = [],
    ) {}
}

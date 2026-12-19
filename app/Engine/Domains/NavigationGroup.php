<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Override;

/**
 * A group of pages in the side navigation, such as Work: its key, its label and its pages.
 */
final readonly class NavigationGroup implements NavigationEntry
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<NavigationItem>  $items
     */
    public function __construct(public string $key, public string $label, public array $items) {}

    #[Override]
    public function leadingIcon(): Option
    {
        return Option::fromValue(array_first($this->items)?->icon);
    }
}

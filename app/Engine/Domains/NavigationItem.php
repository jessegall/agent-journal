<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Concerns\StandsByItself;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Override;

/**
 * One page in the side navigation: the name of its route, its label, its icon and the pages under it. A press on it leads
 * to the page itself, or to the entry route it names.
 */
final readonly class NavigationItem implements NavigationEntry
{
    use StandsByItself;

    /**
     * @param  string  $routeName
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  list<NavigationItem>  $children
     * @param  NavigationSection  $section  the part of the navigation the page stands in
     * @param  int  $position  its place within that part, the lowest first
     * @param  bool  $isInSidebar  false for a page the sidebar opens in another way, such as from the bell
     * @param  Option<string>  $entryRoute  the route a press leads to; the page itself without one
     * @param  list<string>  $tabRoutes  the routes of its tabs whose address does not stand under its own
     * @param  bool  $isAtBottom  true for a page outside every section, at the bottom of the sidebar
     * @param  list<string>  $words  other words the Spotlight finds the page by, such as “to do” for the tasks
     */
    public function __construct(
        public string $routeName,
        public string $label,
        public Icon|ExtensionIcon $icon,
        public array $children = [],
        public NavigationSection $section = NavigationSection::Main,
        public int $position = 0,
        public bool $isInSidebar = true,
        public Option $entryRoute = new None(),
        public array $tabRoutes = [],
        public bool $isAtBottom = false,
        public array $words = [],
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->routeName;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leadingIcon(): Option
    {
        return new Some($this->icon);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hiding(array $keys): self
    {
        return clone ($this, [
            'children' => array_map(static fn (self $child): self => $child->hiding($keys), $this->children),
            'isInSidebar' => $this->isInSidebar && ! in_array($this->routeName, $keys, true),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\Option;
use App\Enums\Icon;

/**
 * One entry of the side navigation: a page, the rows of a source, or a group of those.
 */
interface NavigationEntry
{
    /**
     * What names it in the whole journal: the name of its page's route, or the key of the source or the group.
     */
    public function key(): string;

    /**
     * The icon it shows; none for rows, which each have their own, and for a heading.
     *
     * @return Option<Icon|ExtensionIcon>
     */
    public function leadingIcon(): Option;

    /**
     * The pages and rows it holds: those of a group, or only itself.
     *
     * @return list<NavigationItem|NavigationRows>
     */
    public function members(): array;

    /**
     * What is left of it without the entries the keys name; none when that is nothing.
     *
     * @param  list<string>  $keys
     * @return Option<self>
     */
    public function without(array $keys): Option;

    /**
     * The same entry with what the keys name out of the sidebar.
     *
     * @param  list<string>  $keys
     * @return self
     */
    public function hiding(array $keys): self;
}

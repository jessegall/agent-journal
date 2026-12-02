<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Navigation\Enums\Icon;

/**
 * An item a domain puts in a menu, keyed within that domain: it opens a page of its own domain or sends one of its own
 * actions, bound to the menu's record, and sits in a group of the menu, ordered by position then full key. Each change
 * returns a new item.
 */
final readonly class MenuItem
{
    /**
     * @param  string  $menu  the full key of the menu it joins, such as documents.document-actions
     * @param  string  $route  the name of the route it opens or sends, which takes the menu's record parameter
     * @param  array<string, string>  $query
     * @param  class-string<VisibilityCheck>|null  $visibility  null when everyone who may use its route sees it
     */
    private function __construct(
        public string $key,
        public string $label,
        public string $menu,
        public string $route,
        public array $query = [],
        public string $group = 'main',
        public int $position = 0,
        public Icon|null $icon = null,
        public string|null $visibility = null,
    ) {}

    /**
     * An item that opens the page of the named route on the menu's record, with these query values.
     *
     * @param  array<string, string>  $query
     */
    public static function opens(string $key, string $label, string $menu, string $route, array $query = []): self
    {
        return new self($key, $label, $menu, $route, $query);
    }

    /**
     * An item that sends the action of the named route for the menu's record.
     */
    public static function sends(string $key, string $label, string $menu, string $route): self
    {
        return new self($key, $label, $menu, $route);
    }

    /**
     * The item in this group of its menu, at this position within it.
     */
    public function inGroup(string $group, int $position = 0): self
    {
        return clone ($this, ['group' => $group, 'position' => $position]);
    }

    public function withIcon(Icon $icon): self
    {
        return clone ($this, ['icon' => $icon]);
    }

    /**
     * @param  class-string<VisibilityCheck>  $check
     */
    public function visibleWhen(string $check): self
    {
        return clone ($this, ['visibility' => $check]);
    }
}

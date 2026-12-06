<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Navigation\Enums\Icon;
use App\Support\Resolver\Contracts\Resolver;
use Spatie\LaravelData\Optional;

/**
 * An item a domain puts in a menu, keyed within that domain: it opens a page of its own domain or sends one of its own
 * actions, bound to the menu's record, and sits in a group of the menu, ordered by position then full key. Each change
 * returns a new item.
 */
final readonly class MenuItem
{
    /**
     * @param  string  $menu  the full key of the menu it joins, such as documents.document-actions
     * @param  string|null  $route  the name of the route it opens or sends, which takes the menu's record parameter;
     *                              null for an item its choice resolver builds from the menu's subject
     * @param  array<string, string>  $routeValues  the values the route takes beside the menu's record
     * @param  class-string<VisibilityCheck>|null  $visibility  null when everyone who may use its route sees it
     * @param  class-string<Resolver<mixed>>|null  $choice  the resolver that makes the item's choice from the menu's subject
     * @param  string|null  $optionalOwner  the domain that must be installed for the item to exist
     */
    private function __construct(
        public string $key,
        public string $label,
        public string $menu,
        public string|null $route,
        public array $routeValues = [],
        public string $group = 'main',
        public int $position = 0,
        public Icon|Optional $icon = new Optional(),
        public string|null $visibility = null,
        public string|null $choice = null,
        public string|null $optionalOwner = null,
    ) {}

    /**
     * An item that opens the page of the named route on the menu's record, with these other route values.
     *
     * @param  array<string, string>  $routeValues
     */
    public static function opens(string $key, string $label, string $menu, string $route, array $routeValues = []): self
    {
        return new self($key, $label, $menu, $route, $routeValues);
    }

    /**
     * An item that sends the action of the named route for the menu's record.
     */
    public static function sends(string $key, string $label, string $menu, string $route): self
    {
        return new self($key, $label, $menu, $route);
    }

    /**
     * An item whose choice the resolver makes from the menu's subject: what it does, whether it is disabled and why,
     * and any confirmation; it may refuse, and then the item is left out.
     *
     * @param  class-string<Resolver<mixed>>  $choice
     */
    public static function fromSubject(string $key, string $label, string $menu, string $choice): self
    {
        return new self($key, $label, $menu, null, choice: $choice);
    }

    /**
     * The item exists only while the named domain is installed.
     */
    public function whenOwnerInstalled(string $owner): self
    {
        return clone ($this, ['optionalOwner' => $owner]);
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

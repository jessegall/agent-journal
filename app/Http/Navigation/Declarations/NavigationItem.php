<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Access\Dtos\Ability;
use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\NavigationChildren;
use App\Http\Navigation\Enums\Icon;
use App\Http\Navigation\Exceptions\InvalidNavigationDeclaration;
use App\Records\Contracts\CountQuery;
use Illuminate\Database\Eloquent\Model;

/**
 * An item in the sidebar, keyed within its domain: it opens a page by its route name with route and query values,
 * holds child items, or both. Children are values, so a cycle cannot be written. Each change returns a new item.
 */
final class NavigationItem
{
    /**
     * @param  string|null  $route  the name of the route of the page it opens, or null for an item that only holds children
     * @param  array<string, string>  $routeValues
     * @param  array<string, string>  $queryValues
     * @param  list<NavigationItem>  $children
     * @param  class-string<NavigationChildren>|null  $childrenResolver  null when the item lists no records as children
     * @param  string|null  $group  the full key of a root item's sidebar group, such as web.agents, or null for none
     * @param  Ability|null  $visibility  null when everyone sees the item
     * @param  class-string<CountQuery>|null  $count  null when the item shows no count
     * @param  bool  $isInSidebar  false for a page the command palette finds but the sidebar does not draw
     */
    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Icon|null $icon,
        public readonly string|null $route,
        public readonly array $routeValues = [],
        public readonly array $queryValues = [],
        public readonly array $children = [],
        public readonly string|null $childrenResolver = null,
        public readonly int $position = 0,
        public readonly string|null $group = null,
        public readonly bool $isAtBottom = false,
        public readonly Ability|null $visibility = null,
        public readonly string|null $count = null,
        public readonly bool $isInSidebar = true,
    ) {}

    /**
     * An item that opens the page of the named route.
     *
     * @param  array<string, string>  $values  the values of the route's parameters
     * @param  array<string, string>  $query
     */
    public static function link(
        string $key,
        string $label,
        string $route,
        Icon|null $icon = null,
        array $values = [],
        array $query = [],
        string|null $group = null,
        int $position = 0,
    ): self {
        self::assertNoLooseValues($key, 'route', $values);
        self::assertNoLooseValues($key, 'query', $query);

        return new self($key, $label, $icon, $route, $values, $query, position: $position, group: $group);
    }

    /**
     * An item that opens no page and holds child items, given as values, read per request, or both.
     *
     * @param  list<NavigationItem>  $children
     * @param  class-string<NavigationChildren>|null  $childrenResolver
     */
    public static function heading(
        string $key,
        string $label,
        Icon|null $icon = null,
        array $children = [],
        string|null $childrenResolver = null,
        string|null $group = null,
        int $position = 0,
    ): self {
        if (self::hasNoChildren($children, $childrenResolver)) {
            throw InvalidNavigationDeclaration::nothingToOpen($key);
        }

        return new self(
            $key,
            $label,
            $icon,
            null,
            position: $position,
            group: $group,
        )->withChildren($children, $childrenResolver);
    }

    /**
     * @param  list<NavigationItem>  $children
     */
    public function children(array $children): self
    {
        return $this->withChildren($children, $this->childrenResolver);
    }

    /**
     * @param  class-string<NavigationChildren>  $resolver
     */
    public function childrenFrom(string $resolver): self
    {
        return $this->withChildren($this->children, $resolver);
    }

    /**
     * @param  class-string<CountQuery>  $resolver
     */
    public function count(string $resolver): self
    {
        return clone ($this, ['count' => $resolver]);
    }

    /**
     * @param  class-string<Model>  $model
     */
    public function visibleWhen(AccessType $access, string $model): self
    {
        return clone ($this, ['visibility' => new Ability($access, $model)]);
    }

    /**
     * The item stays out of the sidebar, which draws only the design's pages, and is still found in the command
     * palette.
     */
    public function offSidebar(): self
    {
        return clone ($this, ['isInSidebar' => false]);
    }

    /**
     * @param  list<NavigationItem>  $children
     * @param  class-string<NavigationChildren>|null  $resolver
     */
    private function withChildren(array $children, string|null $resolver = null): self
    {
        foreach ($children as $child) {
            if ($this->hasChildPlacement($child)) {
                throw InvalidNavigationDeclaration::rootOnlyOnChild($this->key, $child->key);
            }
        }

        return clone ($this, ['children' => $children, 'childrenResolver' => $resolver]);
    }

    /**
     * @param  array<mixed>  $arguments
     */
    private static function assertNoLooseValues(string $label, string $type, array $arguments): void
    {
        if (! self::hasNamedTextArguments($arguments)) {
            throw InvalidNavigationDeclaration::valuesNotStrings($label, $type);
        }
    }

    /** @param array<mixed> $arguments */
    private static function hasNamedTextArguments(array $arguments): bool
    {
        return array_all(
            $arguments,
            fn (mixed $argument, int|string $name) => is_string($name) && is_string($argument),
        );
    }

    /**
     * @param  array<array-key, mixed>  $children
     * @phpstan-assert-if-true =array{} $children
     * @phpstan-assert-if-true =null $childrenResolver
     */
    private static function hasNoChildren(array $children, string|null $childrenResolver = null): bool
    {
        return $children === [] && $childrenResolver === null;
    }

    private function hasChildPlacement(\App\Http\Navigation\Declarations\NavigationItem $child): bool
    {
        return $child->group !== null || $child->isAtBottom;
    }
}

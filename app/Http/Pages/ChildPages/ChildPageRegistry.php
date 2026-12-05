<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use PhpOption\Option;

/**
 * The child pages registered for each page, filled once while the journal boots; it holds class names only.
 */
final class ChildPageRegistry
{
    /**
     * @var array<class-string<ChildPageProvider>, list<class-string<ChildPage>>>
     */
    private array $children = [];

    /**
     * Each registered child page by the name of the route that opens it.
     *
     * @var array<string, class-string<ChildPage>>
     */
    private array $pagesByRoute = [];

    /** @var array<string, class-string<ChildPageProvider>> */
    private array $parentsByRoute = [];

    /**
     * @param  class-string<ChildPageProvider>  $parent
     * @param  class-string<ChildPage>  $child
     */
    public function add(string $parent, string $child): void
    {
        $this->children[$parent][] = $child;
        $this->pagesByRoute[$child::route()] = $child;
    }

    /** @param class-string<ChildPageProvider> $parent */
    public function registerParentRoute(string $parent, string $route): void
    {
        $this->parentsByRoute[$route] = $parent;
    }

    public function hasRoute(string $route): bool
    {
        return isset($this->pagesByRoute[$route]) || isset($this->parentsByRoute[$route]);
    }

    /**
     * The child page the named route opens, if a child page is registered for it.
     *
     * @return Option<class-string<ChildPage>>
     */
    public function pageRoutedAs(string $routeName): Option
    {
        return Option::fromArraysValue($this->pagesByRoute, $routeName);
    }

    /**
     * @param  class-string<ChildPage>  $child
     * @return Option<class-string<ChildPageProvider>>
     */
    public function parentRoutedAs(string $route, string $child): Option
    {
        return Option::fromArraysValue($this->parentsByRoute, $route)->filter(
            fn (string $parent) => in_array($child, $this->children[$parent] ?? [], true),
        );
    }

    /**
     * The children registered for the page, lowest position first.
     *
     * @param  class-string<ChildPageProvider>  $parent
     * @return list<class-string<ChildPage>>
     */
    public function childrenOf(string $parent): array
    {
        $children = $this->children[$parent] ?? [];
        usort($children, self::byPosition(...));

        return $children;
    }

    /**
     * @param  class-string<ChildPage>  $first
     * @param  class-string<ChildPage>  $second
     */
    private static function byPosition(string $first, string $second): int
    {
        return $first::position() <=> $second::position();
    }
}

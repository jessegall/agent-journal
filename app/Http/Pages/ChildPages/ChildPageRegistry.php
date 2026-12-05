<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\ChildPages\Contracts\PageActionSource;
use App\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Http\Pages\ChildPages\Data\PagePanelData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\PageObject;
use Illuminate\Contracts\Container\Container;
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

    /** @var array<class-string<PageObject>, list<class-string<PagePanel>>> */
    private array $panels = [];

    /** @var array<class-string<PageObject>, list<class-string<PageActionSource>>> */
    private array $actionSources = [];

    public function __construct(private readonly Container $container) {}

    /**
     * @param  class-string<PageObject>  $parent
     * @param  class-string<PagePanel>  $panel
     */
    public function addPanel(string $parent, string $panel): void
    {
        $this->panels[$parent][] = $panel;
    }

    /**
     * @param  class-string<PageObject>  $parent
     * @return list<PagePanelData>
     */
    public function panelsOf(string $parent): array
    {
        return array_map(fn (string $panel) => $panel::descriptor(), Option::fromArraysValue($this->panels, $parent)->getOrElse([]));
    }

    /**
     * @param  class-string<PageObject>  $parent
     * @return array<string, mixed>
     */
    public function panelPropertiesOf(string $parent): array
    {
        $properties = [];

        foreach (Option::fromArraysValue($this->panels, $parent)->getOrElse([]) as $panel) {
            $source = $this->container->make($panel);
            $properties = array_merge($properties, $source->properties());
        }

        return $properties;
    }

    /**
     * @param  class-string<PageObject>  $parent
     * @param  class-string<PageActionSource>  $source
     */
    public function addActions(string $parent, string $source): void
    {
        $this->actionSources[$parent][] = $source;
    }

    /** @param class-string<PageObject> $parent */
    public function actionsOf(string $parent, string $targetId): PageActionSetData
    {
        $actions = [];

        foreach (Option::fromArraysValue($this->actionSources, $parent)->getOrElse([]) as $source) {
            $contribution = $this->container->make($source);
            $actions = array_merge($actions, $contribution->actionsFor($targetId));
        }

        if ($actions === []) {
            return new PageActionSetData();
        }

        $primary = array_shift($actions);

        return PageActionSetData::led($primary, $actions);
    }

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
            fn (string $parent) => in_array($child, Option::fromArraysValue($this->children, $parent)->getOrElse([]), true),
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
        $children = Option::fromArraysValue($this->children, $parent)->getOrElse([]);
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

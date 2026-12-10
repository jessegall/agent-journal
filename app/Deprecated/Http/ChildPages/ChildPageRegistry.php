<?php

declare(strict_types=1);

namespace App\Deprecated\Http\ChildPages;

use App\Agents\Contracts\AgentRecordList;
use App\Deprecated\Http\Layouts\Agents\AgentRecordsPageLayout;
use App\Deprecated\Http\PagePropertySet;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Deprecated\Http\Pages\ChildPages\Contracts\PageActionSource;
use App\Deprecated\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Deprecated\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Deprecated\Http\Pages\ChildPages\Data\PagePanelData;
use App\Deprecated\Http\Pages\ChildPages\Exceptions\ChildPageRefused;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\PageObject;
use App\Engine\Reflection\Reflector;
use Closure;
use PhpOption\Option;
use Spatie\LaravelData\Optional;
use App\Deprecated\Http\ChildPages\ChildPagePropertyReader;

/**
 * The child pages registered for each page, filled once while the journal boots; it holds class names only, and
 * makes each panel and action source from the current request's container, so they read the request's own actor.
 *
 * @deprecated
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

    /**
     * @var array<string, class-string<ChildPageProvider>>
     */
    private array $parentsByRoute = [];

    /**
     * @var array<string, list<class-string<PagePanel>>>
     */
    private array $panels = [];

    /**
     * @var array<class-string<PageObject>, list<class-string<PageActionSource>>>
     */
    private array $actionSources = [];

    /**
     * @param  Closure(class-string): object  $make
     */
    public function __construct(private readonly Closure $make) {}

    /**
     * @param  class-string<PagePanel>  $panel
     */
    public function addPanel(string $slot, string $panel): void
    {
        $this->panels[$slot][] = $panel;
    }

    /**
     * @return list<PagePanelData>
     */
    public function panelsOf(string $slot): array
    {
        return array_map(fn (string $panel) => $panel::descriptor(), Option::fromArraysValue($this->panels, $slot)->getOrElse([]));
    }

    /**
     * Adds the props of every panel registered for the slot, each under its own panel as producer.
     */
    public function contributePanelProperties(string $slot, PagePropertySet $fields): void
    {
        foreach (Option::fromArraysValue($this->panels, $slot)->getOrElse([]) as $panel) {
            /** @var PagePanel $source */
            $source = ($this->make)($panel);
            $fields->add($panel, $source->properties());
        }
    }

    /**
     * @param  class-string<PageObject>  $parent
     * @param  class-string<PageActionSource>  $source
     */
    public function addActions(string $parent, string $source): void
    {
        $this->actionSources[$parent][] = $source;
    }

    /**
     * @param  class-string<PageObject>  $parent
     */
    public function actionsOf(string $parent, string $targetId): PageActionSetData
    {
        $actions = [];

        foreach ($this->actionSourcesOf($parent) as $source) {
            $actions = [
                ...$actions,
                ...$this->actionsFrom($source, $targetId),
            ];
        }

        if (! $this->hasActions($actions)) {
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
        if (! Reflector::extendsType($child, $parent)) {
            throw ChildPageRefused::notExtending($child, $parent);
        }

        $this->children[$parent][] = $child;
        $this->pagesByRoute[$child::route()] = $child;
    }

    /**
     * @param  class-string<ChildPageProvider>  $parent
     */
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
     * @param  class-string<AgentRecordsPageLayout>  $page
     */
    public function recordListOf(string $page): AgentRecordList
    {
        /** @var AgentRecordList $list */
        $list = ($this->make)($page::recordListType());

        return $list;
    }

    /**
     * @param  class-string<ChildPageProvider>  $parent
     * @param  array<string, string|int>  $routeValues
     * @return list<ChildPageTabData>
     */
    public function tabsOf(string $parent, array $routeValues, string $targetId): array
    {
        $children = $this->childrenOf($parent);
        /** @var ChildPagePropertyReader $properties */
        $properties = ($this->make)(ChildPagePropertyReader::class);

        return array_map(
            fn (string $page) => ChildPageTabData::from([
                'key' => $page::key(),
                'label' => $page::label(),
                'count' => $this->countFor($page, $targetId),
                'href' => route($page::route(), $routeValues, false),
                'only' => $properties->selectedBySibling($page),
            ]),
            $children,
        );
    }

    /**
     * @param  class-string<ChildPage>  $page
     */
    private function countFor(string $page, string $targetId): int|Optional
    {
        if (Reflector::extendsType($page, AgentRecordsPageLayout::class)) {
            return $this->recordListOf($page)->countOf($targetId);
        }

        return $page::countFor($targetId);
    }

    /**
     * @param  class-string<ChildPage>  $first
     * @param  class-string<ChildPage>  $second
     */
    private static function byPosition(string $first, string $second): int
    {
        return $first::position() <=> $second::position();
    }

    /**
     * @param  class-string<PageObject>  $parent
     * @return list<class-string<PageActionSource>>
     */
    private function actionSourcesOf(string $parent): array
    {
        return Option::fromArraysValue($this->actionSources, $parent)->getOrElse([]);
    }

    /**
     * The actions one source offers for the record, made from the current request's container.
     *
     * @param  class-string<PageActionSource>  $source
     * @return list<PageActionData>
     */
    private function actionsFrom(string $source, string $targetId): array
    {
        /** @var PageActionSource $contribution */
        $contribution = ($this->make)($source);

        return $contribution->actionsFor($targetId);
    }

    /**
     * @param  array<array-key, mixed>  $actions
     *
     * @phpstan-assert-if-true !array{} $actions
     */
    private function hasActions(array $actions): bool
    {
        return $actions !== [];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Screens\Exceptions\ChildScreenRefused;

/**
 * The child pages each domain registers, by the page they extend, filled once while the journal boots; it holds class names
 * only.
 */
final class ChildScreenRegistry
{
    /**
     * @var array<class-string, list<class-string<ChildScreen>>>
     */
    private array $children = [];

    /**
     * Adds a child screen to the children of the page it extends; refused when the page has a child of its key already.
     *
     * @param  class-string  $page
     * @return void
     *
     * @throws ChildScreenRefused
     */
    public function add(string $page): void
    {
        $reflector = Reflector::of($page);

        if (! $reflector->implements(ChildScreen::class)) {
            throw ChildScreenRefused::notChildScreen($page);
        }

        $parent = self::layoutOf($reflector)->getOrThrow(ChildScreenRefused::withoutParent($page));

        /** @var class-string<ChildScreen> $page */
        $this->assertKeyFree($parent->name(), $page);

        $this->children[$parent->name()][] = $reflector->name();
    }

    /**
     * The child screens registered for a parent page, by their position and then their key.
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent&ChildScreen>>
     */
    public function childrenOf(string $parent): array
    {
        /**
         * @var list<class-string<TParent&ChildScreen>> $children
         */
        $children = Option::fromArraysValue($this->children, $parent)->getOrElse([]);

        usort($children, self::byPosition(...));

        return $children;
    }

    /**
     * The child screens of a parent page as its tabs, each at its address for the parent's route values.
     *
     * @param  class-string  $parent
     * @param  array<string, string>  $parameters
     * @return list<ChildScreenTabData>
     */
    public function tabsOf(string $parent, array $parameters): array
    {
        $tabs = [];

        foreach ($this->childrenOf($parent) as $page) {
            $tabs[] = ChildScreenTabData::ofPage($page, $parameters);
        }

        return $tabs;
    }

    /**
     * The panel beside a page with its child screens as tabs, for the page's route values, closing to the page alone.
     *
     * @param  class-string  $parent
     * @param  string  $key
     * @param  string  $label
     * @param  array<string, string>  $parameters
     * @param  string  $pageRoute
     * @param  Option<class-string>  $openPage
     * @return PagePanelData
     */
    public function panelOf(
        string $parent,
        string $key,
        string $label,
        array $parameters,
        string $pageRoute,
        Option $openPage = new None(),
    ): PagePanelData {
        $tabs = $this->tabsOf($parent, $parameters);
        $closeHref = route($pageRoute, $parameters);

        return PagePanelData::ofChildScreens($key, $label, $tabs, $openPage, $closeHref);
    }

    /**
     * The layout the child is grouped under: the nearest class it extends that names its parent page, or else the class
     * it extends.
     *
     * @param  Reflector<object>  $child
     * @return Option<Reflector<object>>
     */
    private static function layoutOf(Reflector $child): Option
    {
        foreach ($child->classAndParents() as $layout) {
            $namesParent = $layout->findAttribute(ParentPage::class)->isDefined();

            if ($namesParent) {
                return new Some($layout);
            }
        }

        return $child->parent();
    }

    /**
     * Refuses a child whose key a child of the same page has already.
     *
     * @param  class-string  $parent
     * @param  class-string<ChildScreen>  $page
     * @return void
     */
    private function assertKeyFree(string $parent, string $page): void
    {
        foreach ($this->childrenOf($parent) as $sibling) {
            $isSameKey = $sibling::key() === $page::key();

            if ($isSameKey) {
                throw ChildScreenRefused::sameKey($sibling, $page);
            }
        }
    }

    /**
     * Orders two child screens by their position, and two of one position by their key.
     *
     * @param  class-string<ChildScreen>  $first
     * @param  class-string<ChildScreen>  $second
     * @return int
     */
    private static function byPosition(string $first, string $second): int
    {
        return [
            $first::position(),
            $first::key(),
        ] <=> [
            $second::position(),
            $second::key(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The child pages the domains that run list, by the page they extend.
 */
#[Scoped]
final readonly class ChildScreenRegistry implements Contracts\ChildScreenRegistry
{
    /**
     * The children of each page, by their position and then their key.
     *
     * @var array<class-string, list<class-string>>
     */
    private array $children;

    /**
     * @param  Journal  $journal
     *
     * @throws ChildScreenRefused
     */
    public function __construct(Journal $journal)
    {
        $pages = $journal->pages()->ownedBy($journal->domains()->names())->withAttribute(ChildScreen::class);

        $this->children = array_map(self::inOrder(...), self::byLayout($pages->names()));
    }

    /**
     * The pages by the layout they belong to, each by its key; refused when two of one layout have the same key.
     *
     * @param  list<class-string>  $pages
     * @return array<class-string, array<string, class-string>>
     *
     * @throws ChildScreenRefused
     */
    private static function byLayout(array $pages): array
    {
        $children = [];

        foreach ($pages as $page) {
            $layout = self::layoutOf(Reflector::of($page))->getOrThrow(ChildScreenRefused::withoutParent($page));
            $key = ChildScreen::of($page)->key;

            foreach (Option::fromValue($children[$layout->name()][$key] ?? null) as $sibling) {
                throw ChildScreenRefused::sameKey($sibling, $page);
            }

            $children[$layout->name()][$key] = $page;
        }

        return $children;
    }

    /**
     * {@inheritDoc}
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent>>
     */
    #[Override]
    public function childrenOf(string $parent): array
    {
        /**
         * @var list<class-string<TParent>> $children
         */
        $children = Option::fromArraysValue($this->children, $parent)->getOrElse([]);

        return $children;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tabsOf(string $parent, array $parameters): array
    {
        $tabs = [];

        foreach ($this->childrenOf($parent) as $page) {
            if (ChildScreen::of($page)->isTab) {
                $tabs[] = ChildScreenTabData::ofPage($page, $parameters);
            }
        }

        return $tabs;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

        $panel = PagePanelData::ofChildScreens($key, $label, $tabs, $openPage, $closeHref);

        foreach ($openPage->filter(self::isUnderSharedTab(...)) as $page) {
            $listHref = route(ChildScreen::of($page)->route, $parameters);

            return $panel->withBackHref($listHref);
        }

        return $panel;
    }

    /**
     * Whether the page opens under the tab of a sibling, as a record does under the tab of its list.
     *
     * @param  class-string  $page
     * @return bool
     */
    private static function isUnderSharedTab(string $page): bool
    {
        return Reflector::of($page)->hasAttribute(SharedTab::class);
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
        return $child->findClassWithAttribute(ParentPage::class)->orElse($child->parent());
    }

    /**
     * The children by their position and then their key.
     *
     * @param  array<string, class-string>  $children
     * @return list<class-string>
     */
    private static function inOrder(array $children): array
    {
        usort($children, self::byPosition(...));

        return $children;
    }

    /**
     * Orders two child screens by their position, and two of one position by their key.
     *
     * @param  class-string  $first
     * @param  class-string  $second
     * @return int
     */
    private static function byPosition(string $first, string $second): int
    {
        $one = ChildScreen::of($first);
        $other = ChildScreen::of($second);

        return [$one->position, $one->key] <=> [$other->position, $other->key];
    }
}

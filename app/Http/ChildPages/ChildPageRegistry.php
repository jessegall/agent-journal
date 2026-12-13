<?php

declare(strict_types=1);

namespace App\Http\ChildPages;

use App\Engine\Reflection\Reflector;
use App\Http\ChildPages\Contracts\ChildPage;
use App\Http\ChildPages\Data\ChildPageTabData;
use App\Http\ChildPages\Exceptions\ChildPageRefused;
use PhpOption\Option;

/**
 * The child pages each domain registers, by the page they extend, filled once while the journal boots; it holds class names
 * only.
 */
final class ChildPageRegistry
{
    /**
     * @var array<class-string, list<class-string<ChildPage>>>
     */
    private array $children = [];

    /**
     * Adds a child page to the children of the page it extends.
     *
     * @param  class-string  $page
     * @return void
     *
     * @throws ChildPageRefused
     */
    public function add(string $page): void
    {
        $reflector = Reflector::of($page);

        if (! $reflector->implements(ChildPage::class)) {
            throw ChildPageRefused::notChildPage($page);
        }

        $parent = $reflector->parent()->getOrThrow(ChildPageRefused::withoutParent($page));

        $this->children[$parent->name()][] = $reflector->name();
    }

    /**
     * The child pages registered for a parent page, by their position.
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent&ChildPage>>
     */
    public function childrenOf(string $parent): array
    {
        /**
         * @var list<class-string<TParent&ChildPage>> $children
         */
        $children = Option::fromArraysValue($this->children, $parent)->getOrElse([]);

        usort($children, self::byPosition(...));

        return $children;
    }

    /**
     * The child pages of a parent page as its tabs, each at its address for the parent's route values.
     *
     * @param  class-string  $parent
     * @param  array<string, string>  $parameters
     * @return list<ChildPageTabData>
     */
    public function tabsOf(string $parent, array $parameters): array
    {
        $tabs = [];

        foreach ($this->childrenOf($parent) as $page) {
            $tabs[] = ChildPageTabData::ofPage($page, $parameters);
        }

        return $tabs;
    }

    /**
     * Orders two child pages by their position.
     *
     * @param  class-string<ChildPage>  $first
     * @param  class-string<ChildPage>  $second
     * @return int
     */
    private static function byPosition(string $first, string $second): int
    {
        return $first::position() <=> $second::position();
    }
}

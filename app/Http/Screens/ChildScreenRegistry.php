<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Reflection\Reflector;
use App\Http\Screens\Contracts\ChildScreen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use PhpOption\Option;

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
     * Adds a child page to the children of the page it extends.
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

        $parent = $reflector->parent()->getOrThrow(ChildScreenRefused::withoutParent($page));

        $this->children[$parent->name()][] = $reflector->name();
    }

    /**
     * The child pages registered for a parent page, by their position.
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
     * The child pages of a parent page as its tabs, each at its address for the parent's route values.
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
     * Orders two child pages by their position.
     *
     * @param  class-string<ChildScreen>  $first
     * @param  class-string<ChildScreen>  $second
     * @return int
     */
    private static function byPosition(string $first, string $second): int
    {
        return $first::position() <=> $second::position();
    }
}

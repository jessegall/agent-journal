<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Exceptions\ChildScreenRefused;

/**
 * The children of one sort that the domains that run list, by the layout they belong to.
 */
final readonly class ChildrenByParent
{
    /**
     * @param  array<class-string, list<class-string>>  $children  the children of each layout, by their position and then their key
     */
    private function __construct(private array $children) {}

    /**
     * The children that carry the attribute.
     *
     * @param  Journal  $journal
     * @param  class-string<ChildPlace>  $attribute
     * @return self
     *
     * @throws ChildScreenRefused
     */
    public static function withAttribute(Journal $journal, string $attribute): self
    {
        $children = $journal->pages()->ownedBy($journal->domains()->names())->withAttribute($attribute);

        return new self(array_map(self::inOrder(...), self::byLayout($children->names())));
    }

    /**
     * The children of the layout, by their position and then their key.
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent>>
     */
    public function of(string $parent): array
    {
        /**
         * @var list<class-string<TParent>> $children
         */
        $children = Option::fromArraysValue($this->children, $parent)->getOrElse([]);

        return $children;
    }

    /**
     * The children by the layout they belong to, each by its key; refused when two of one layout have the same key.
     *
     * @param  list<class-string>  $listed
     * @return array<class-string, array<string, class-string>>
     *
     * @throws ChildScreenRefused
     */
    private static function byLayout(array $listed): array
    {
        $children = [];

        foreach ($listed as $child) {
            $layout = self::layoutOf(Reflector::of($child))->getOrThrow(ChildScreenRefused::withoutParent($child));
            $key = ChildPlace::of($child)->key;

            foreach (Option::fromValue($children[$layout->name()][$key] ?? null) as $sibling) {
                throw ChildScreenRefused::sameKey($sibling, $child);
            }

            $children[$layout->name()][$key] = $child;
        }

        return $children;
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
     * Orders two children by their position, and two of one position by their key.
     *
     * @param  class-string  $first
     * @param  class-string  $second
     * @return int
     */
    private static function byPosition(string $first, string $second): int
    {
        $one = ChildPlace::of($first);
        $other = ChildPlace::of($second);

        return [$one->position, $one->key] <=> [$other->position, $other->key];
    }
}

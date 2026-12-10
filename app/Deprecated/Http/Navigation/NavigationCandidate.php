<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation;

use App\Deprecated\Support\Declarations\RegisteredNavigation;

/**
 * One navigation item in this request's index: its checked declaration, the keys from the root down to it, its
 * surviving children in order, and the dynamic contribution it came in with, or none for a declared item.
 *
 * @deprecated
 */
final readonly class NavigationCandidate
{
    /**
     * @param  list<string>  $path  the keys of its ancestors from the root, then its own
     * @param  list<NavigationCandidate>  $children
     * @param  int|null  $contribution  the number of the children reader's item it belongs to, null when declared
     */
    public function __construct(
        public RegisteredNavigation $navigation,
        public array $path,
        public array $children,
        public int|null $contribution = null,
    ) {}

    /**
     * @param  list<NavigationCandidate>  $children
     */
    public function withChildren(array $children): self
    {
        return clone ($this, ['children' => $children]);
    }

    public function key(): string
    {
        return $this->navigation->key;
    }

    /**
     * Where it sits among its siblings.
     */
    public function position(): int
    {
        return $this->navigation->navigationItem->position;
    }

    /**
     * The group a root is shown in, empty for none.
     */
    public function group(): string
    {
        return (string) $this->navigation->navigationItem->group;
    }

    /**
     * Whether the root sits in a sidebar group, which the menu then names.
     */
    public function isGrouped(): bool
    {
        return $this->navigation->navigationItem->group !== null;
    }

    public function isHome(): bool
    {
        return $this->navigation->routeName === 'home';
    }

    /**
     * This item without the children a dropped contribution brought, its children ordered by position then key; none
     * when it came with a dropped contribution itself, or opens no page and keeps no child.
     *
     * @param  array<int, true>  $dropped
     * @return list<NavigationCandidate>
     */
    public function withoutDropped(array $dropped): array
    {
        if ($this->hasDroppedContribution($dropped)) {
            return [];
        }

        $kept = array_map(fn (self $child) => $child->withoutDropped($dropped), $this->children);
        $children = array_merge([], ...$kept);

        if ($this->hasNoDestination($children)) {
            return [];
        }

        usort($children, fn (self $one, self $other) => [
            $one->position(),
            $one->key(),
        ] <=> [
            $other->position(),
            $other->key(),
        ]);

        return [$this->withChildren($children)];
    }

    /**
     * How far below a root it sits: 0 for a root.
     */
    public function depth(): int
    {
        return count($this->path) - 1;
    }

    /**
     * This item, then every item below it, in display order.
     *
     * @return list<NavigationCandidate>
     */
    public function withDescendants(): array
    {
        $descendants = array_map(fn (self $child) => $child->withDescendants(), $this->children);

        return [
            $this,
            ...array_merge([], ...$descendants),
        ];
    }

    /**
     * Whether the navigation item shows a count.
     */
    public function isCounted(): bool
    {
        return $this->navigation->navigationItem->count !== null;
    }

    /**
     * @param  array<array-key, mixed>  $dropped
     *
     * @phpstan-assert-if-true !=null $this->contribution
     */
    private function hasDroppedContribution(array $dropped): bool
    {
        return $this->contribution !== null && array_key_exists($this->contribution, $dropped);
    }

    /**
     * @param  array<array-key, mixed>  $children
     *
     * @phpstan-assert-if-true =array{} $children
     */
    private function hasNoDestination(array $children): bool
    {
        return $this->navigation->routeName === null && $children === [];
    }
}

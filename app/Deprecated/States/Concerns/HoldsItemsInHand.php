<?php

declare(strict_types=1);

namespace App\Deprecated\States\Concerns;

use App\Deprecated\States\Contracts\Work\HeldItem;
use PhpOption\Option;

/**
 * The records a work state holds in hand, oldest first: the last one is the one in focus. It always holds one at least,
 * kept in its items property.
 *
 * @template TItem of HeldItem
 *
 * @deprecated
 */
trait HoldsItemsInHand
{
    /**
     * @param  TItem  $oldest
     * @param  TItem  ...$later
     */
    public static function of(HeldItem $oldest, HeldItem ...$later): static
    {
        return new static([$oldest, ...array_values($later)]);
    }

    /**
     * @return TItem
     */
    public function focused(): HeldItem
    {
        return $this->items[array_key_last($this->items)];
    }

    public function holds(string $id): bool
    {
        return $this->itemsWith($id) !== [];
    }

    public function holdsOnly(string $id): bool
    {
        return $this->allBut($id) === [];
    }

    public function isFocusedOn(string $id): bool
    {
        return $this->focused()->heldId() === $id;
    }

    /**
     * The same items with this one in focus: taken in at the end, in place of an earlier one of its record.
     *
     * @param  TItem  $item
     */
    public function takenIn(HeldItem $item): static
    {
        return static::of(...[...$this->allBut($item->heldId()), $item]);
    }

    /**
     * The same items with the one held moved to the end, in focus; as they were when it holds none of that id.
     */
    public function focusedOn(string $id): static
    {
        $others = $this->allBut($id);
        $focused = $this->itemsWith($id);

        return static::of(...[...$others, ...$focused]);
    }

    /**
     * The other items, when another one stays.
     */
    public function without(string $id): static
    {
        return static::of(...$this->allBut($id));
    }

    /**
     * The item held for this id, when one is.
     *
     * @return Option<TItem>
     */
    public function itemOf(string $id): Option
    {
        return Option::fromArraysValue($this->itemsWith($id), 0);
    }

    /**
     * @return list<TItem>
     */
    private function allBut(string $id): array
    {
        return array_values(array_filter($this->items, fn (HeldItem $item) => $item->heldId() !== $id));
    }

    /**
     * @return list<TItem>
     */
    private function itemsWith(string $id): array
    {
        return array_values(array_filter($this->items, fn (HeldItem $item) => $item->heldId() === $id));
    }
}

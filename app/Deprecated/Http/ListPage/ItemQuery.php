<?php

declare(strict_types=1);

namespace App\Deprecated\Http\ListPage;

use Illuminate\Support\Collection;

/**
 * A list page's query over rows held in memory, such as the skills the code ships: it filters, counts and pages them
 * the way a database query does, so a search provider and a filter work on either.
 *
 * @template TItem
 *
 * @deprecated
 */
final class ItemQuery
{
    /**
     * @param  Collection<int, TItem>  $items
     */
    public function __construct(private Collection $items) {}

    /**
     * @param  list<TItem>  $items
     * @return self<TItem>
     */
    public static function of(array $items): self
    {
        return new self(new Collection($items));
    }

    /**
     * Keeps only the items that pass.
     *
     * @param  callable(TItem): bool  $passes
     * @return self<TItem>
     */
    public function where(callable $passes): self
    {
        $this->items = $this->items->filter($passes)->values();

        return $this;
    }

    public function count(): int
    {
        return $this->items->count();
    }

    /**
     * @return self<TItem>
     */
    public function forPage(int $page, int $size): self
    {
        return new self($this->items->forPage($page, $size)->values());
    }

    /**
     * @return Collection<int, TItem>
     */
    public function get(): Collection
    {
        return $this->items->values();
    }
}

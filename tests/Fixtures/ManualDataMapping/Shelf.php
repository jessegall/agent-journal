<?php

declare(strict_types=1);

namespace Tests\Fixtures\ManualDataMapping;

use App\Engine\Options\Option;
use Illuminate\Support\Collection;

/**
 * Lists a shelf's items in every way the rule judges.
 */
final class Shelf
{
    /**
     * @param  list<ShelfItem>  $items
     * @return list<ShelfItemData>
     */
    public function byFactory(array $items): array
    {
        return array_map(ShelfItemData::ofItem(...), $items);
    }

    /**
     * @param  Collection<int, ShelfItem>  $items
     * @return list<ShelfItemData>
     */
    public function byArrowFunction(Collection $items): array
    {
        return $items->map(static fn (ShelfItem $item): ShelfItemData => ShelfItemData::ofItem($item))->all();
    }

    /**
     * @param  Collection<int, ShelfItem>  $items
     * @return list<ShelfItemData>
     */
    public function byNew(Collection $items): array
    {
        return $items->map(static fn (ShelfItem $item): ShelfItemData => new ShelfItemData($item))->all();
    }

    /**
     * @param  list<ShelfItem>  $items
     * @return list<ShelfItemData>
     */
    public function byLoop(array $items): array
    {
        $list = [];

        foreach ($items as $item) {
            $list[] = ShelfItemData::ofItem($item);
        }

        return $list;
    }

    /**
     * Each item with the shelf's name beside it: more than the item, so the rule leaves it.
     *
     * @param  list<ShelfItem>  $items
     * @return list<ShelfItemData>
     */
    public function withShelfName(array $items, string $shelf): array
    {
        $list = [];

        foreach ($items as $item) {
            $list[] = ShelfItemData::ofShelfItem($shelf, $item);
        }

        return $list;
    }

    /**
     * The names of the items: no Data class is made, so the rule leaves it.
     *
     * @param  list<ShelfItem>  $items
     * @return list<string>
     */
    public function names(array $items): array
    {
        return array_map(ShelfItem::nameOf(...), $items);
    }

    /**
     * The items, made by Laravel Data from each item: what the rule asks for.
     *
     * @param  list<ShelfItem>  $items
     * @return Collection<int, ShelfItemData>
     */
    public function byCollect(array $items): Collection
    {
        return ShelfItemData::collect($items, Collection::class);
    }

    /**
     * The one item that may be there, after another step on it: no list, so the rule leaves it.
     *
     * @param  Option<ShelfItem>  $item
     * @return Option<ShelfItemData>
     */
    public function ofOneItem(Option $item): Option
    {
        return $item->map($this->cleaned(...))->map(ShelfItemData::ofItem(...));
    }
}

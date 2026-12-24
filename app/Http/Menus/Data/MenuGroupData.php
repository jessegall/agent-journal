<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Items of a menu that belong together, drawn between lines.
 */
#[TypeScript]
final class MenuGroupData extends JournalData
{
    public const string DELETE = 'delete';

    public const string LEADING = 'primary';

    public const string RELATED = 'related';

    /**
     * @param  string  $key
     * @param  list<MenuItemData>  $items
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(MenuItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * A group of the items.
     *
     * @param  string  $key
     * @param  list<MenuItemData>  $items
     * @return self
     */
    public static function items(string $key, array $items): self
    {
        return new self($key, $items);
    }

    /**
     * A group of the page's actions.
     *
     * @param  string  $key
     * @param  list<PageActionData>  $actions
     * @return self
     */
    public static function ofActions(string $key, array $actions): self
    {
        $items = MenuItemData::collect($actions);

        return new self($key, array_values($items));
    }

    /**
     * The group with only the items that are offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        return clone ($this, ['items' => MenuItemData::offeredOf($this->items, $isOffered)]);
    }

    /**
     * The group with one more item, after its others.
     */
    public function withItem(MenuItemData $item): self
    {
        return clone ($this, ['items' => [...$this->items, $item]]);
    }

    /**
     * The group of the record's delete; empty for a record that has none.
     *
     * @param  Option<PageActionData>  $delete
     * @return self
     */
    public static function ofDelete(Option $delete = new None()): self
    {
        $items = MenuItemData::collect([...$delete]);

        return new self(self::DELETE, array_values($items));
    }
}

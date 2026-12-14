<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A list of items, one line each with its detail at the right; a paged list shows one page of them.
 */
final class MenuListData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'list';
    }

    /**
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @param  int  $pageSize  the items of one page; 0 for a list that is not paged
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly int $pageSize,
    ) {}

    /**
     * The list of the items, paged by the page size, or all shown when it is 0.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @param  int  $pageSize
     * @return self
     */
    public static function of(string $key, array $items, int $pageSize): self
    {
        return new self($key, $items, $pageSize);
    }
}

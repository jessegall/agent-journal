<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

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
     * @param  bool  $isChoosable  whether the cursor can stand on its rows; false for rows that only report
     * @param  Option<string>  $repeatFor  the screen value whose rows the one item is repeated for, its {row.<name>} marks
     *                                     filled from each; none for a list of its own items
     * @param  bool  $hasLinesBelow  whether each item's line stands under its label rather than beside it
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly int $pageSize,
        public readonly bool $isChoosable,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $repeatFor,
        public readonly bool $hasLinesBelow = false,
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
        return new self($key, $items, $pageSize, true, None::create());
    }

    /**
     * The list of the items, each with its line under its label, for lines too long to stand beside the labels.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return self
     */
    public static function withLinesBelow(string $key, array $items): self
    {
        return new self(
            $key,
            $items,
            0,
            true,
            None::create(),
            true,
        );
    }

    /**
     * A list of one item repeated for each row of the screen value, such as the conversations running in a folder that
     * only the machine has.
     */
    public static function repeated(string $key, string $valueName, ListPageItemData $item): self
    {
        return new self($key, [$item], 0, true, new Some($valueName));
    }

    /**
     * Rows that only report, one item repeated for each row of the screen value, such as the folders only the machine
     * has.
     */
    public static function repeatedReport(string $key, string $valueName, ListPageItemData $item): self
    {
        return new self($key, [$item], 0, false, new Some($valueName));
    }

    /**
     * Rows that only report what they found, which the cursor passes by.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return self
     */
    public static function reporting(string $key, array $items): self
    {
        return new self($key, $items, 0, false, None::create());
    }
}

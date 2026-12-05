<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything a list page's layout draws: title, count, whether it holds nothing at all, rows and the one chosen,
 * actions, views, filters, search, pager, note, empty state, reader start, own row component and creation forms.
 */
#[TypeScript]
final class ListPageLayoutData extends Data
{
    /**
     * @param  list<ListPageItemData>  $items
     * @param  list<PageLinkData>  $views
     * @param  list<PageLinkData>  $filters
     * @param  list<FormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        public readonly int $total,
        public readonly bool $isBlank,
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly string|null $selectedKey,
        public readonly string $listHref,
        public readonly PageActionSetData $actions,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $views,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $filters,
        public readonly ListPageSearchData|Optional $search,
        public readonly ListPagePagerData $pager,
        public readonly string|null $note,
        public readonly PageNoticeData $empty,
        public readonly PageNoticeData|Optional $start,
        public readonly PageComponentData|Optional $rowComponent,
        public readonly PageComponentData|Optional $slotComponent,
        #[DataCollectionOf(FormData::class)]
        public readonly array $forms,
    ) {}

    /**
     * @param  list<ListPageItemData>  $rows
     */
    public static function forRows(
        string $title,
        string $href,
        array $rows,
        PageNoticeData $empty,
        PageActionSetData $actions,
        string|null $selectedKey,
        string|null $note = null,
        PageNoticeData|Optional $start = new Optional(),
        PageComponentData|Optional $slotComponent = new Optional(),
    ): self {
        $total = count($rows);

        return new self(
            title: $title,
            total: $total,
            isBlank: false,
            items: $rows,
            selectedKey: $selectedKey,
            listHref: $href,
            actions: $actions,
            views: [],
            filters: [],
            search: Optional::create(),
            pager: new ListPagePagerData(1, 1),
            note: $note,
            empty: $empty,
            start: $start,
            rowComponent: Optional::create(),
            slotComponent: $slotComponent,
            forms: [],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything a list page's layout draws: its title and count, its rows and the one chosen, its actions, views,
 * filters, search, pager and note, what it shows while empty and in its reader while nothing is chosen,
 * the page's own row component, when it has one, and the creation forms its actions open.
 */
#[TypeScript]
final class ListPageLayoutData extends Data
{
    /**
     * @param  list<ListPageRowData>  $rows
     * @param  list<PageLinkData>  $views
     * @param  list<PageLinkData>  $filters
     * @param  list<CreationFormData>  $forms
     */
    public function __construct(
        public readonly string $title,
        public readonly int $total,
        #[DataCollectionOf(ListPageRowData::class)]
        public readonly array $rows,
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
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
    ) {}
}

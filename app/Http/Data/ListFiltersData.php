<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The address of a list page without a record chosen, and the filters it offers.
 */
#[TypeScript]
final class ListFiltersData extends JournalData
{
    /**
     * @param  string  $listHref
     * @param  list<PageLinkData>  $choices
     * @param  Option<ListSearchData>  $search  the list's search; none for a list that cannot be searched
     * @param  Option<PageNoticeData>  $noneHere  what the list shows when the filter that is on leaves nothing
     * @param  string  $filterLabel
     * @param  string  $removeLabel
     */
    public function __construct(
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
        public readonly Option $search,
        public readonly Option $noneHere,
        public readonly string $filterLabel,
        public readonly string $removeLabel,
    ) {}
}

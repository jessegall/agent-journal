<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What narrows a list: the address of the whole list with its search and filter kept, the filter choices and the search.
 *
 * @deprecated
 */
#[TypeScript]
final class ListFiltersData extends Data
{
    /**
     * @param  list<PageLinkData>  $choices
     */
    public function __construct(
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
        public readonly ListPageSearchData|Optional $search,
    ) {}
}

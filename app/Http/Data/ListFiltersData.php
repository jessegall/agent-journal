<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     */
    public function __construct(
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $search,
    ) {}

}

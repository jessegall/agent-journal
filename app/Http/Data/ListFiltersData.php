<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The address of a list page without a record chosen, and the filters it offers.
 */
#[TypeScript]
final class ListFiltersData extends Data
{
    /**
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

    /**
     * A list that offers no filters.
     */
    public static function unfiltered(string $listHref): self
    {
        return new self($listHref, [], None::create());
    }

    /**
     * A list that offers its search and no filters.
     */
    public static function searchable(string $listHref, ListSearchData $search): self
    {
        return new self($listHref, [], new Some($search));
    }
}

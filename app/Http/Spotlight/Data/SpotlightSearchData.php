<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Http\AppContext\SearchResultData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the search box shows for its words and filters: the records named by them and the texts that hold them.
 */
#[TypeScript]
final class SpotlightSearchData extends JournalData
{
    /**
     * @param  list<SearchResultData>  $lines
     * @param  list<SearchFoundData>  $found
     * @param  int  $count  how many results there are, up to the most that are counted
     * @param  bool  $isCountCapped
     * @param  bool  $hasMore  whether more texts can be read by scrolling
     * @param  list<SearchOfferData>  $offers
     */
    public function __construct(
        #[DataCollectionOf(SearchResultData::class)]
        public readonly array $lines,
        #[DataCollectionOf(SearchFoundData::class)]
        public readonly array $found,
        public readonly int $count,
        public readonly bool $isCountCapped,
        public readonly bool $hasMore,
        #[DataCollectionOf(SearchOfferData::class)]
        public readonly array $offers,
    ) {}
}

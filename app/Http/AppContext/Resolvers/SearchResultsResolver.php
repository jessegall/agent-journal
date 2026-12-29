<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Http\AppContext\SearchResultData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PageVisibilityReader;
use Illuminate\Http\Request;
use Override;

/**
 * The records of every domain that hold the words the request searches for.
 *
 * @implements PageResolver<list<SearchResultData>>
 */
final readonly class SearchResultsResolver implements PageResolver
{
    public const string WORDS = 'search';

    private const int LIMIT = 20;

    public function __construct(
        private Request $request,
        private Search $search,
        private CurrentActor $current,
        private PageVisibilityReader $visibility,
    ) {}

    /**
     * The hits for the words in the request, none when there are no words.
     *
     * @return list<SearchResultData>
     */
    #[Override]
    public function resolve(): array
    {
        $words = $this->request->string(self::WORDS)->toString();
        $hits = $this->search->find(new SearchQuery($words, self::LIMIT, viewer: $this->current->acting()));

        $viewer = $this->current->actor();

        $seen = array_filter(
            $hits,
            fn (SearchHit $hit): bool => $this->visibility->seesAddress($viewer, $hit->address),
        );

        $results = SearchResultData::collect(array_values($seen));

        return array_values($results);
    }
}

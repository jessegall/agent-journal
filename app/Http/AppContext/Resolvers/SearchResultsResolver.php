<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Http\AppContext\SearchResultData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Override;

/**
 * The records of every domain that hold the words the request searches for.
 *
 * @implements PageResolver<list<SearchResultData>>
 */
final readonly class SearchResultsResolver implements PageResolver
{
    /**
     * The words.
     */
    public const string WORDS = 'search';

    /**
     * The limit.
     */
    private const int LIMIT = 20;

    public function __construct(private Request $request, private Search $search, private CurrentActor $current) {}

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

        $results = SearchResultData::collect($hits);

        return array_values($results);
    }
}

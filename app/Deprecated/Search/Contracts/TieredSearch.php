<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Contracts;

use App\Deprecated\Records\Contracts\ReferenceRecognizer;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Dtos\TieredSearchSource;
use App\Deprecated\Search\Exceptions\StatementTimedOut;
use App\Deprecated\Search\Exceptions\WorkBudgetSpent;
use Illuminate\Database\Eloquent\Model;

/**
 * The shared search over a source of records: titles by tier, then long text in segments, and a reread of held hits.
 *
 * @deprecated
 */
interface TieredSearch
{
    /**
     * The most rows of one title tier a call reads at once.
     */
    public const int BLOCK_RECORD_LIMIT = 32;

    /**
     * The characters of long text a body read takes from each record at once.
     */
    public const int SEGMENT_CHARACTER_LIMIT = 2048;

    /**
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     *
     * @throws StatementTimedOut
     * @throws WorkBudgetSpent
     */
    public function search(SearchQuery|RefreshCandidateQuery $query, TieredSearchSource $source): SearchBatch;

    /**
     * The hit of the numbered record the words name in full, when the reader may open it.
     *
     * @template TModel of Model
     *
     * @param  TieredSearchSource<TModel>  $source
     */
    public function numberedReference(
        SearchQuery $query,
        ReferenceRecognizer $recognizer,
        TieredSearchSource $source,
    ): SearchResult|null;
}

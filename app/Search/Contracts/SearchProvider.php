<?php

declare(strict_types=1);

namespace App\Search\Contracts;

use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;

/**
 * A domain's search over one searchable: it answers a query, or a RefreshCandidateQuery query, with one batch. A
 * closure declared in its place takes the same query and returns the same batch. It charges its work against the
 * query's budget before each read and reads only what the reader's grant admits.
 *
 * @deprecated
 */
interface SearchProvider
{
    /**
     * One batch of matches for the query, or the candidates to look at again on a refresh.
     */
    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch;
}

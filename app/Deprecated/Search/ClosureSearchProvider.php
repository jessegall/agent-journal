<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Search\Contracts\SearchProvider;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchQuery;
use Closure;

/**
 * A small provider a domain declared as a closure, asked the same way as a provider class, in request scope.
 *
 * @deprecated
 */
final readonly class ClosureSearchProvider implements SearchProvider
{
    public function __construct(private Closure $search) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        return ($this->search)($query);
    }
}

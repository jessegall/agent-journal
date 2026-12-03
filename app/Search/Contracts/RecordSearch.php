<?php

declare(strict_types=1);

namespace App\Search\Contracts;

use App\Search\Data\SearchAnswer;
use App\Search\Data\SearchOwner;
use App\Search\Data\SearchReader;
use App\Search\Data\SearchRequest;

/**
 * One search across every declared source the reader may search: a fresh search, its continuation or a discovery.
 */
interface RecordSearch
{
    /**
     * The records of the owner that match the request and that the reader may see.
     */
    public function search(SearchOwner $owner, SearchReader $reader, SearchRequest $request): SearchAnswer;
}

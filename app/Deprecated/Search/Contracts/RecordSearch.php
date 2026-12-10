<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Contracts;

use App\Deprecated\Search\Dtos\SearchOutput;
use App\Deprecated\Search\Dtos\SearchOwner;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Dtos\SearchRequest;

/**
 * One search across every declared source the reader may search: a fresh search, its continuation or a discovery.
 *
 * @deprecated
 */
interface RecordSearch
{
    /**
     * The records of the owner that match the request and that the reader may see.
     */
    public function search(SearchOwner $owner, SearchReader $reader, SearchRequest $request): SearchOutput;
}

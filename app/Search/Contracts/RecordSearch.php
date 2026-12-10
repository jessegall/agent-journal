<?php

declare(strict_types=1);

namespace App\Search\Contracts;

use App\Search\Dtos\SearchOutput;
use App\Search\Dtos\SearchOwner;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchRequest;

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

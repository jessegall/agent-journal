<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\SearchHit;

/**
 * Something an agent searches beside the records, such as the help.
 */
interface SearchSource
{
    /**
     * The word that names it as a type to look in.
     */
    public function type(): string;

    /**
     * The attributes that are searched, the one that names a hit first.
     *
     * @return non-empty-list<string>
     */
    public function attributes(): array;

    /**
     * What holds the words where the query looks.
     *
     * @param  SearchQuery  $query
     * @return list<SearchHit>
     */
    public function find(SearchQuery $query): array;
}

<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\SearchHit;

/**
 * Finds a domain's records that hold some words: each domain lists its own.
 */
interface SearchProvider
{
    /**
     * The attributes that can be searched, by the type of their record; an attribute of the parts inside a record, such as
     * the messages of a chat, is written messages.body.
     *
     * @return array<string, list<string>>
     */
    public function attributes(): array;

    /**
     * The domain's records that hold the words where the query looks, each with the places that hold them.
     *
     * @return list<SearchHit>
     */
    public function search(SearchQuery $query): array;
}

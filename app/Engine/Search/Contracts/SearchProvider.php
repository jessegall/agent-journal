<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Search\SearchHit;

/**
 * Finds a domain's records that hold some words: each domain lists its own.
 */
interface SearchProvider
{
    /**
     * The domain's records that hold the words, at most this many.
     *
     * @param  string  $words
     * @param  int  $limit
     * @return list<SearchHit>
     */
    public function search(string $words, int $limit): array;
}

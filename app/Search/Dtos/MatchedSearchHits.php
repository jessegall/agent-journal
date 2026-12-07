<?php

declare(strict_types=1);

namespace App\Search\Dtos;

/** The buffered hits a refresh kept, with their current search results by identity. */
final readonly class MatchedSearchHits
{
    /**
     * @param  list<BufferedHit>  $buffer
     * @param  array<string, SearchResult>  $results
     */
    public function __construct(public array $buffer, public array $results) {}
}

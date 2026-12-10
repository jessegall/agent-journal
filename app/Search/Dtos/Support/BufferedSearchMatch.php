<?php

declare(strict_types=1);

namespace App\Search\Dtos\Support;

use App\Search\Dtos\BufferedHit;
use App\Search\Dtos\SearchResult;

/** The buffered hits a refresh kept, with their current search results by identity. 
 * @deprecated
 */
final readonly class BufferedSearchMatch
{
    /**
     * @param  list<BufferedHit>  $buffer
     * @param  array<string, SearchResult>  $results
     */
    public function __construct(public array $buffer, public array $results) {}
}

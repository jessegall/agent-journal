<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos\Support;

use App\Deprecated\Search\Dtos\BufferedHit;
use App\Deprecated\Search\Dtos\SearchResult;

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

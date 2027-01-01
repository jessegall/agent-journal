<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Search\SearchHit;

/**
 * What a search finds for a person: the records its words name, and the texts inside records that hold them.
 */
final class FoundByWords extends JournalDto
{
    /**
     * @param  list<SearchHit>  $named
     * @param  list<FoundText>  $texts  the ones that hold the most words first when they are ranked, else the newest
     */
    public function __construct(
        public readonly array $named,
        public readonly array $texts,
    ) {}
}

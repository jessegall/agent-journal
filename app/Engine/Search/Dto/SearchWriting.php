<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * Who wrote the text a search found, when its record says, and when.
 */
final class SearchWriting extends JournalDto
{
    /**
     * @param  Option<string>  $writerId
     * @param  CarbonImmutable  $writtenAt
     */
    public function __construct(
        public readonly Option $writerId,
        public readonly CarbonImmutable $writtenAt,
    ) {}
}

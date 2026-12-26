<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;

/**
 * Which part of a record holds the words, who wrote it and when.
 */
final class SearchPart extends JournalDto
{
    public function __construct(
        public readonly string $id,
        public readonly int $number,
        public readonly string $writerId,
        public readonly CarbonImmutable $writtenAt,
    ) {}
}

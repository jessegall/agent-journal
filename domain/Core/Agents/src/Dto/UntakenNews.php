<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;

/**
 * News an agent has taken none of for too long.
 */
final class UntakenNews extends JournalDto
{
    public function __construct(
        public readonly int $count,
        public readonly CarbonImmutable $since,
    ) {}
}

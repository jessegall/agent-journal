<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How many commands an agent started in the last whole minute.
 */
final class AgentStarts extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  Option<int>  $starts  none while it is not known
     */
    public function __construct(
        public readonly string $actorId,
        public readonly Option $starts = new None(),
    ) {}
}

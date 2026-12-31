<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a child agent waits for before it goes on.
 */
final class WorkWait extends JournalDto
{
    /**
     * @param  string  $words  what it waits for, as its status shows it
     * @param  bool  $isForUser  whether a user has to answer it
     * @param  Option<string>  $agentId  the agent it waits for; none when it waits for something else
     */
    public function __construct(
        public readonly string $words,
        public readonly bool $isForUser = false,
        public readonly Option $agentId = new None(),
    ) {}
}

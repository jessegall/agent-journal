<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a subagent waits for before it goes on.
 */
final class SubagentWait extends JournalDto
{
    /**
     * @param  string  $words  what it waits for, as its status shows it
     * @param  bool  $isForUser  whether a user has to answer it
     */
    public function __construct(
        public readonly string $words,
        public readonly bool $isForUser = false,
    ) {}
}

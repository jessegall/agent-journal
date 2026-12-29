<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use Domain\Core\Agents\States\WaitingState;

/**
 * What the agents that may wait are waiting on, read for all of them at once.
 */
final readonly class AssignmentWaits
{
    /**
     * @param  array<string, list<WaitingState>>  $processWaits  by the agent's actor
     * @param  array<string, list<string>>  $askedInboxIds  where a user owes the agent an answer, by the agent's actor
     * @param  array<string, string>  $ownerNames  who owns each inbox that has an owner, by the inbox
     */
    public function __construct(
        public array $processWaits = [],
        public array $askedInboxIds = [],
        public array $ownerNames = [],
    ) {}
}

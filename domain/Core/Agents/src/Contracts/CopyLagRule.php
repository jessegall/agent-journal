<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Says whether an agent hears that its copy of the project is behind, such as a setting of the chat it works in.
 */
interface CopyLagRule
{
    /**
     * Whether the copy of the agent is behind on purpose, so nobody is notified.
     */
    public function isBehindOnPurpose(string $actorId): bool;
}

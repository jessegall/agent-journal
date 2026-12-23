<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Says whether the subagents of an agent may read outside their folder, such as a setting of the chat it works in.
 */
interface SubagentReachRule
{
    /**
     * Whether the subagents of the main agent may read and search outside their folder.
     */
    public function letsSubagentsReadOutside(string $mainActorId): bool;
}

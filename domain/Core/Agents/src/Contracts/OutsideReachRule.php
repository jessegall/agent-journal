<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Says whether the child agents of an agent may read outside their folder, such as a setting of the chat it works in.
 */
interface OutsideReachRule
{
    /**
     * Whether the child agents of the main agent may read and search outside their folder.
     */
    public function letsReadOutside(string $mainActorId): bool;
}

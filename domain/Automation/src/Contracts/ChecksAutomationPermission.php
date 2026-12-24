<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * A domain's decision on whether an actor may still use the tool that set up unattended work.
 */
interface ChecksAutomationPermission
{
    /**
     * Whether the actor retains permission for the operation.
     */
    public function allows(string $actorId, string $tool): bool;
}

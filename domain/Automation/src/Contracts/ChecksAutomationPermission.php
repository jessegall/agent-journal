<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Options\Option;

/**
 * A domain's decision on whether an actor may still use the tool that set up unattended work.
 */
interface ChecksAutomationPermission
{
    /**
     * Whether the actor retains permission for the operation.
     */
    public function allows(string $actorId, string $tool): bool;

    /**
     * Why the actor's shell rules refuse the command; none when they allow it.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<string>
     */
    public function refusalOfCommand(string $actorId, string $command): Option;
}

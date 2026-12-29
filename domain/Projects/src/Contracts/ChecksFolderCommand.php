<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;

/**
 * A domain's decision on whether an agent may run a command in the folder on its user's machine.
 */
interface ChecksFolderCommand
{
    /**
     * Why the agent's shell rules refuse the command; none when they allow it.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<string>
     */
    public function refusalOf(string $actorId, string $command): Option;
}

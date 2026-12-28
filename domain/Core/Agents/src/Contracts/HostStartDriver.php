<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Sessions\Dto\RunOrigin;

/**
 * A start driver that can start an agent beside the run of another, such as in the terminal that one works in.
 */
interface HostStartDriver extends AgentStartDriver
{
    /**
     * Whether an agent can start beside this run now.
     */
    public function offersHost(RunOrigin $origin): bool;
}

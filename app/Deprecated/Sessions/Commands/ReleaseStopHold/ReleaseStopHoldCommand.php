<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\ReleaseStopHold;

use App\Deprecated\Sessions\SessionCommand;

/**
 * The owner releases one exact hold of an agent's running session, named by its id, so the agent may stop again with
 * its failures counted afresh.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class ReleaseStopHoldCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public string $holdId,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenSession;

use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Sessions\SessionCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Opens a session of the agent on the driver and account and gives its id; only the action that starts the agent's
 * work runs it.
 *
 * @extends SessionCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenSessionCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public SessionOptions $options,
    ) {}
}

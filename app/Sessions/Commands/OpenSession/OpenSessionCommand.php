<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Support\Data\RecordIdentity;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\SessionCommand;

/**
 * Opens a session of the agent on the driver and account and gives its id; only the action that starts the agent's
 * work runs it.
 *
 * @extends SessionCommand<RecordIdentity>
 */
final readonly class OpenSessionCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public SessionOptions $options,
    ) {}
}

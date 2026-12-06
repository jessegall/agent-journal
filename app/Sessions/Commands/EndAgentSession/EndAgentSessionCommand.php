<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Sessions\SessionCommand;

/**
 * Ends a session: its states close and it is marked ended; only the action that ends the session runs it.
 *
 * @extends SessionCommand<null>
 */
final readonly class EndAgentSessionCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}

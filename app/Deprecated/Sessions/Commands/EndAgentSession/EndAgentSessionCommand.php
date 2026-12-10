<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\EndAgentSession;

use App\Deprecated\Sessions\SessionCommand;

/**
 * Ends a session that was asked to leave, once its driver has stopped.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class EndAgentSessionCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}

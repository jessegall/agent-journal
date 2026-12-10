<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\CloseSessionStack;

use App\Deprecated\Sessions\SessionCommand;

/**
 * Closes the session's stack; only the ending of a session runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class CloseSessionStackCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}

<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CloseSessionStack;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * Closes the session's stack; only the ending of a session runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(CloseSessionStackHandler::class)]
final readonly class CloseSessionStackCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}

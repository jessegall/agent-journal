<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSessionStack;

use App\Sessions\SessionCommand;

/**
 * Opens the session's stack on its base states; only the opening of a session runs it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class OpenSessionStackCommand extends SessionCommand
{
    public function __construct(public string $sessionId) {}
}

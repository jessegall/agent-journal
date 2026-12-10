<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenSessionStack;

use App\Deprecated\Sessions\SessionCommand;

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

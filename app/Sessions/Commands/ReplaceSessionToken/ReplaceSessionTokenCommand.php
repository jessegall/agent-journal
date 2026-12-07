<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReplaceSessionToken;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * Makes the token of the digest the session's one credential; only an action that hands the session a token runs it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(ReplaceSessionTokenHandler::class)]
final readonly class ReplaceSessionTokenCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $digest,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A terminal session was registered from a linked folder on a host machine: its own terminal runs its turns.
 *
 * @deprecated
 */
final readonly class TerminalSessionRegistered implements SessionEvent, SessionFact
{
    public function __construct(
        public string $sessionId,
        public string $hostMachineFolderId,
    ) {}
}

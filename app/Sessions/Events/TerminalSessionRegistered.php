<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionFact;

/**
 * A terminal session was registered from a linked folder on a host machine: its own terminal runs its turns.
 */
final readonly class TerminalSessionRegistered implements SessionEvent, SessionFact
{
    use DefersUntilCommit;

    public function __construct(
        public string $sessionId,
        public string $hostMachineFolderId,
    ) {}
}

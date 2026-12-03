<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * A start's journal session ended, raised inside the transaction that ended it.
 */
#[TransactionListenerConsent]
final readonly class SessionClosed implements SessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string $sessionId,
    ) {}
}

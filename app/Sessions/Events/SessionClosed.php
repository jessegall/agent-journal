<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A start's journal session ended, raised inside the transaction that ended it.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class SessionClosed implements AgentActivityUpdate, SessionEvent
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
    ) {}
}

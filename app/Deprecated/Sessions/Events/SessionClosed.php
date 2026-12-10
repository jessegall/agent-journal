<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Sessions\Events\SessionEvent;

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

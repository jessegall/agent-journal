<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * The owner chose how a session its provider refused goes on: the same provider session once more, or a new one; the
 * work held back is offered again.
 *
 * @deprecated
 */
final readonly class ProviderSessionRecoveryChosen implements SessionEvent, SessionFact
{
    public function __construct(
        public string $sessionId,
        public bool $isNewProviderSession,
    ) {}
}

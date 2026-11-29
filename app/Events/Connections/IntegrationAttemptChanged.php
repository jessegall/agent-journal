<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Contracts\Events\UserScopedFact;

/**
 * A Connect attempt moved to another phase, after the move was saved; the callback gateway's demand and the owner's
 * Integrations page follow it.
 */
final readonly class IntegrationAttemptChanged implements
    ConnectionEvent,
    IntegrationEvent,
    UserScopedFact
{
    public function __construct(public string $attemptId, public string $ownerId, public AttemptPhase $phase) {}
}

<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Contracts\Events\UserScopedFact;

/**
 * A connected provider account was attached, renewed or disconnected, after the change was saved.
 */
final readonly class IntegrationAccountChanged implements
    ConnectionEvent,
    IntegrationEvent,
    UserScopedFact
{
    public function __construct(
        public string $accountId,
        public string $ownerId,
        public IntegrationAccountStatus $status,
    ) {}
}

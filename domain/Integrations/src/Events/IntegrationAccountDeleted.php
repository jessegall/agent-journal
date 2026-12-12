<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An integration account was deleted.
 */
final readonly class IntegrationAccountDeleted implements IntegrationAccountEvent
{
    public function __construct(
        public string $accountId,
        public int $number,
        public string $actorId,
    ) {}
}

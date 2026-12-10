<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An integration account was created.
 */
final readonly class IntegrationAccountCreated implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}

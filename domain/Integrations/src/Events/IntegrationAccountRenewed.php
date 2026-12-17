<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An integration account's reads were approved with a fresh token.
 */
final readonly class IntegrationAccountRenewed implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}

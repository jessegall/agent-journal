<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A waiting account got a new one-time code.
 */
final readonly class ConnectCodeRenewed implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}

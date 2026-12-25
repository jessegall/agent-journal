<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The user of an account has to choose whether updates of the journal may use it.
 */
final readonly class UpdateUseRequested implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}

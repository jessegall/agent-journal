<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An owner connected an account, or replaced the credential of one already connected.
 */
final readonly class IntegrationAccountConnected implements IntegrationEvent
{
    public function __construct(public string $accountId) {}
}

<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * The journal's application at a provider instance was registered with its client, after the change was saved.
 */
final readonly class IntegrationApplicationRegistered implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $applicationId) {}
}

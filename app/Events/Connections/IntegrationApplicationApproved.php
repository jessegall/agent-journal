<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * The owner approved the journal's application at a provider instance again, for a module that changed since, after
 * the change was saved.
 */
final readonly class IntegrationApplicationApproved implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $applicationId) {}
}

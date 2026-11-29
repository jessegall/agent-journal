<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * A Connect's one-use browser code was issued for a step, after its digest was saved; it carries ids only.
 */
final readonly class IntegrationHandoffIssued implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $handoffId, public string $attemptId) {}
}

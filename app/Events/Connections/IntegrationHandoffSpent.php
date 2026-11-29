<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * A Connect's one-use browser code was spent, after the spend was saved; it carries ids only.
 */
final readonly class IntegrationHandoffSpent implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $handoffId, public string $attemptId) {}
}

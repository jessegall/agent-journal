<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * A Connect attempt's hold on the callback gateway was pinned to an endpoint or released, after the change was saved.
 */
final readonly class CallbackLeaseChanged implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $leaseId, public bool $isReleased) {}
}

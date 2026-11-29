<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\BindingRuntimeEvent;

/**
 * A session's lease on a connected folder ended because the folder was revoked.
 */
final readonly class BindingRuntimeLeaseRevoked implements BindingRuntimeEvent, ConnectionEvent
{
    public function __construct(public string $bindingId, public string $runtimeId) {}
}

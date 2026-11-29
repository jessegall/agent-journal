<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\BindingRuntimeEvent;

/**
 * A connected folder's device confirmed a session's runtime stopped.
 */
final readonly class BindingRuntimeStopConfirmed implements BindingRuntimeEvent, ConnectionEvent
{
    public function __construct(public string $bindingId, public string $runtimeId) {}
}

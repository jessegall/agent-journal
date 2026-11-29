<?php

declare(strict_types=1);

namespace App\Connections\Contracts;

use App\Contracts\Events\Event;

/**
 * A step of a session's runtime on a connected folder: recorded, or its stop confirmed.
 */
interface BindingRuntimeEvent extends Event
{
    public string $bindingId { get; }

    public string $runtimeId { get; }
}

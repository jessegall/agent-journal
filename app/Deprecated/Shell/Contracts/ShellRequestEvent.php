<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a shell request: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface ShellRequestEvent extends Event
{
    public string $requestId { get; }
}

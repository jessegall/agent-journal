<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change of a process run, from its start by a host to how it ended.
 *
 * @deprecated
 */
interface ProcessRunEvent extends Event
{
    public string $runId { get; }
}

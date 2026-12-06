<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\ProcessEntity;
use App\States\Contracts\Events\Event;

/**
 * A change of a process run, from its start by a host to how it ended.
 */
interface ProcessRunEvent extends Event, ProcessEntity
{
    public string $runId { get; }
}

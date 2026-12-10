<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * @deprecated
 */
interface ScriptTestEvent extends Event
{
    public string $runId { get; }
}

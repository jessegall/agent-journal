<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\States\Contracts\Events\Event;

interface ScriptTestEvent extends Event
{
    public string $runId { get; }
}

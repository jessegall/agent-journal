<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use Domain\Scripts\ScriptEntity;
use App\States\Contracts\Events\Event;

interface ScriptTestEvent extends Event, ScriptEntity
{
    public string $runId { get; }
}

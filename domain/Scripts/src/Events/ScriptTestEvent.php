<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\States\Contracts\Events\Event;
use Domain\Scripts\ScriptEntity;

interface ScriptTestEvent extends Event, ScriptEntity
{
    public string $runId { get; }
}

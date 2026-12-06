<?php

declare(strict_types=1);

namespace App\Scripts\Events;

use App\Scripts\ScriptEntity;
use App\States\Contracts\Events\Event;

interface ScriptTestEvent extends Event, ScriptEntity
{
    public string $runId { get; }
}

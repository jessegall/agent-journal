<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use Domain\Scripts\Contracts\ScriptTestRunEvent;

final readonly class ScriptTestQueued implements ScriptTestRunEvent
{
    public function __construct(public string $runId) {}
}

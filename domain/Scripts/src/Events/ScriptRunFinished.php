<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use Domain\Scripts\Enums\ScriptRunStatus;
use Domain\Profiles\Events\ProfileEvent;

/**
 * A profile's script run finished in the state given.
 */
final readonly class ScriptRunFinished implements ProfileEvent
{
    public function __construct(
        public string $runId,
        public ScriptRunStatus $status,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use Domain\Profiles\Events\ProfileEvent;
/**
 * A profile's script run stopped at a line to wait for a step.
 */
final readonly class ScriptRunSuspended implements ProfileEvent
{
    public function __construct(
        public string $runId,
        public int $line,
    ) {}
}

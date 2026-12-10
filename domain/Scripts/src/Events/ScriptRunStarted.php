<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use Domain\Profiles\Events\ProfileEvent;
/**
 * A profile's script run started on the process generation given.
 */
final readonly class ScriptRunStarted implements ProfileEvent
{
    public function __construct(
        public string $runId,
        public int $generation,
    ) {}
}

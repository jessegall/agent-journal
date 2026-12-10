<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A profile's script run stopped at a line to wait for a step.
 *
 * @deprecated
 */
final readonly class ScriptRunSuspended implements Event
{
    public function __construct(
        public string $runId,
        public int $line,
    ) {}
}

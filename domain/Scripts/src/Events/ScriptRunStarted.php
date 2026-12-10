<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A profile's script run started on the process generation given.
 *
 * @deprecated
 */
final readonly class ScriptRunStarted implements Event
{
    public function __construct(
        public string $runId,
        public int $generation,
    ) {}
}

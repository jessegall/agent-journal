<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\States\Contracts\Events\Event;
use Domain\Scripts\Enums\ScriptRunStatus;

/**
 * A profile's script run finished in the state given.
 *
 * @deprecated
 */
final readonly class ScriptRunFinished implements Event
{
    public function __construct(
        public string $runId,
        public ScriptRunStatus $status,
    ) {}
}

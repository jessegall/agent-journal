<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A run of a script finished.
 */
final readonly class ScriptRunFinished implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $runId) {}
}

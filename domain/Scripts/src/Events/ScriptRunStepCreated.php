<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A run of a script took a step.
 */
final readonly class ScriptRunStepCreated implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $runId) {}
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A run of a script kept the store values it read up to its newest step.
 */
final readonly class ScriptRunUpdated implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $runId) {}
}

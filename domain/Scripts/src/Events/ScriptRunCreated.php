<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script began a run, or wrote down one that ran.
 */
final readonly class ScriptRunCreated implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $runId) {}
}

<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * An automation got a run, which waits to do its work.
 */
final readonly class AutomationRunStarted implements AutomationEvent
{
    public function __construct(public string $automationId, public string $place, public string $runId) {}
}

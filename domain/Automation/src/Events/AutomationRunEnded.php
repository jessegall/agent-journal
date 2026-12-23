<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use Domain\Automation\Enums\RunStatus;

/**
 * A run of an automation ended: its work is done, failed or no longer asked for.
 */
final readonly class AutomationRunEnded implements AutomationEvent
{
    public function __construct(
        public string $automationId,
        public string $place,
        public string $runId,
        public RunStatus $status,
    ) {}
}

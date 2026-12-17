<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Drivers\Data\NativeSubagentData;

/**
 * A run's program reported a native child starting or stopping.
 */
final readonly class NativeSubagentReported implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public NativeSubagentData $report,
    ) {}
}

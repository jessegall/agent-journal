<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Sessions\Enums\DriverRunType;

/**
 * A driver run's turn started: its agent works for the subject until the run ends.
 */
final readonly class DriverRunStarted implements DriverRunEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public DriverRunType $type,
    ) {}
}

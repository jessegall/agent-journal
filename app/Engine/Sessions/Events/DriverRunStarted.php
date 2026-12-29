<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\OneAgentChange;
use App\Engine\Sessions\Enums\DriverRunType;

/**
 * A driver run's turn started: its agent works for the subject until the run ends.
 */
final readonly class DriverRunStarted implements DriverRunEvent, DriverRunSessionEvent, DriverRunShownEvent, DriverRunStateEvent, OneAgentChange
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  DriverRunType  $type
     * @param  Option<string>  $workingFolder
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public DriverRunType $type,
        public Option $workingFolder = new None(),
    ) {}
}

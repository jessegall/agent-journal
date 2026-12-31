<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\StoppedWork;

/**
 * Someone requested that a run's driver stop its turn.
 */

final readonly class DriverRunStopRequested implements DriverRunEvent, DriverRunShownEvent, DriverRunStateEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  StoppedWork  $work
     * @param  Option<string>  $turnId  the turn that stops, as a run in a terminal has many; none when the run names none
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public StoppedWork $work = StoppedWork::Ended,
        public Option $turnId = new None(),
    ) {}
}

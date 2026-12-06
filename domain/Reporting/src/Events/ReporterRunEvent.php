<?php

declare(strict_types=1);

namespace Domain\Reporting\Events;

use App\States\Contracts\Events\Event;
use Domain\Reporting\ReportingEntity;

/**
 * A fact about reporter runs: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface ReporterRunEvent extends Event, ReportingEntity
{
    public string $runId { get; }
}

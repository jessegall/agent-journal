<?php

declare(strict_types=1);

namespace Domain\Sequences\Contracts;

use App\States\Contracts\Events\Event;
use Domain\Sequences\SequenceEntity;

/**
 * A fact about one run of a sequence: it started, reached or ended a step, or ended.
 */
interface SequenceRunEvent extends Event, SequenceEntity
{
    public string $runId { get; }
}

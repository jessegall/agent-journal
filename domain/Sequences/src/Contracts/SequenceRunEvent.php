<?php

declare(strict_types=1);

namespace Domain\Sequences\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about one run of a sequence: it started, reached or ended a step, or ended.
 *
 * @deprecated
 */
interface SequenceRunEvent extends Event
{
    public string $runId { get; }
}

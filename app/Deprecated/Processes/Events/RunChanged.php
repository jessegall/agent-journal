<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Processes\Data\SegmentProjection;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A run changed after its change was stored: its next update number, and the segments that changed with the reading each
 * now shows. A client that sees a gap in the numbers reloads the run's snapshot.
 *
 * @deprecated
 */
final readonly class RunChanged implements AgentActivityUpdate, ProcessEvent
{
    /**
     * @param  list<SegmentProjection>  $segments
     */
    public function __construct(public string $runId, public int $sequence, public array $segments) {}
}

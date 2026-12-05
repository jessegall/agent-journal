<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Processes\Data\SegmentProjection;

/**
 * A run changed after its change was stored: its next update number, and the segments that changed with the reading each
 * now shows. A client that sees a gap in the numbers reloads the run's snapshot.
 */
final readonly class RunChanged implements AgentActivityUpdate, ProcessEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<SegmentProjection>  $segments
     */
    public function __construct(public string $runId, public int $sequence, public array $segments) {}
}

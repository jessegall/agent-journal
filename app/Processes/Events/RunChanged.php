<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Processes\Data\PartProjection;

/**
 * A run changed after its change was stored: its next update number, and the parts that changed with the reading each
 * now shows. A client that sees a gap in the numbers reloads the run's snapshot.
 */
final readonly class RunChanged implements AgentActivityUpdate, ProcessEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<PartProjection>  $parts
     */
    public function __construct(public string $runId, public int $sequence, public array $parts) {}
}

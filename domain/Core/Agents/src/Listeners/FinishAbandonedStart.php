<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Turns\StartRecorder;

/**
 * Ends the start of an agent whose turn ended without its worker, as abandoned, so no chat shows it starting for ever.
 */
final readonly class FinishAbandonedStart
{
    public function __construct(private StartRecorder $starts, private TurnLock $lock) {}

    /**
     * Records the end, unless a worker still runs the turn, which records itself how its start went.
     */
    public function handle(DriverRunEnded $ended): void
    {
        if (! $this->lock->isTaken($ended->actorId)) {
            $this->starts->abandonAll($ended->actorId);
        }
    }
}

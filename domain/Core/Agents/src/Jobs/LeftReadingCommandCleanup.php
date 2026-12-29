<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Core\Agents\CleanUp\ReadingCommandStopper;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Stops the reading commands that finished child agents left running.
 */
#[RunEvery(1)]
final class LeftReadingCommandCleanup implements BusMessage, ShouldQueue
{
    /**
     * The minutes a child agent has to be quiet since its report.
     */
    private const int QUIET_MINUTES = 5;

    /**
     * Stops those of the agents quiet for that long.
     */
    public function handle(ReadingCommandStopper $stopper): void
    {
        $stopper->stopQuietSince(now()->subMinutes(self::QUIET_MINUTES));
    }
}

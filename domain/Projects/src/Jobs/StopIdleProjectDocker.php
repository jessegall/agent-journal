<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Stops each folder's daemon that its agent has not used for a quiet time; its data stays and its next turn starts it
 * again.
 */
#[RunEvery(1)]
final class StopIdleProjectDocker implements BusMessage, ShouldQueue
{
    /**
     * Stops the idle daemons.
     */
    public function handle(ProjectDockerRunner $docker): void
    {
        $docker->stopIdle();
    }
}

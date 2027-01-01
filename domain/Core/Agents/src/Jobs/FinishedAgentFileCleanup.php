<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\CleanUp\Contracts\AgentFileStore;
use Domain\Core\Agents\CleanUp\FinishedAgentReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Support\Arr;

/**
 * Removes the sessions of agents in containers that nobody needs any more. On a user's machine the terminals do so
 * themselves.
 */
#[RunEvery(10)]
#[Queue('long'), Connection('long')]
final class FinishedAgentFileCleanup implements BusMessage, ShouldQueue
{
    /**
     * How many agents one round takes, as each needs a container that removes its transcripts.
     */
    private const int LIMIT = 20;

    /**
     * Removes the files of some of them, taken at random, so one that fails holds up none of the others.
     */
    public function handle(AgentFileStore $files, FinishedAgentReader $agents): void
    {
        $actorIds = $agents->finishedAmong($files->actorIds());

        foreach (array_slice(Arr::shuffle($actorIds), 0, self::LIMIT) as $actorId) {
            rescue(static fn () => $files->removeUnused($actorId));
        }
    }
}

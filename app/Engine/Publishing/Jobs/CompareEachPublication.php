<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Publishing\PublicationComparer;
use App\Engine\Publishing\RunningAgentReader;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\UniqueFor;

/**
 * Compares the files of every agent that runs and has a version in use with that version. One that stopped is compared
 * once it runs again. It may take a minute with many agents, so it runs with the workers for long work. The changes of a
 * few seconds share one run, which only its static dispatch sees to.
 */
#[Connection('images'), Queue('images'), Delay(self::DELAY_SECONDS), UniqueFor(self::UNIQUE_SECONDS)]
final class CompareEachPublication implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /**
     * How long a comparison waits for more changes to share it, in seconds.
     */
    public const int DELAY_SECONDS = 10;

    /**
     * How long a comparison that never started keeps others from the line, in seconds.
     */
    public const int UNIQUE_SECONDS = 600;

    /**
     * Compares the files of now of each agent that runs with its version in use.
     */
    public function handle(RunningAgentReader $running, ActorResolver $actors, PublicationComparer $comparer): void
    {
        foreach ($running->actorIdsWithVersionInUse() as $actorId) {
            $comparer->compare($actors->actorOf($actorId));
        }
    }
}

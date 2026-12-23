<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Publishing\PublicationComparer;
use App\Engine\Publishing\PublishedFileReader;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\UniqueFor;

/**
 * Compares the files of one agent with its version in use. The changes of a few seconds share one run, which only its
 * static dispatch sees to.
 */
#[UniqueFor(CompareEachPublication::UNIQUE_SECONDS)]
#[Connection('images'), Queue('images'), Delay(CompareEachPublication::DELAY_SECONDS)]
final class CompareAgentPublication implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $actorId) {}

    /**
     * The changes of one agent share a run, those of two agents do not.
     */
    public function uniqueId(): string
    {
        return $this->actorId;
    }

    /**
     * Compares the agent's files; nothing for one without a version in use or one that is gone.
     */
    public function handle(PublishedFileReader $published, ActorResolver $actors, PublicationComparer $comparer): void
    {
        if (! $published->hasVersionInUse($this->actorId)) {
            return;
        }

        foreach ($actors->findActor($this->actorId) as $agent) {
            $comparer->compare($agent);
        }
    }
}

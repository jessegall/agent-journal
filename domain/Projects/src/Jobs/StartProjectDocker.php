<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Queue\Enums\WorkerLine;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Starts the Docker of the folder an agent works in, for the container it uses it from. A command of the agent waits
 * for it, and so may its turn, so it runs on the copy workers ahead of the copies.
 */
final class StartProjectDocker implements Job, ShouldBeUnique, ShouldQueue
{
    public string $connection = WorkerLine::Copies->value;

    public string $queue = WorkerLine::AWAITED_QUEUE;

    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 120;

    /**
     * @param  string  $actorId
     * @param  string  $container  the name the container has for itself
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $container,
    ) {}

    /**
     * Commands that need the Docker at the same moment share one start.
     */
    public function uniqueId(): string
    {
        return $this->container;
    }

    /**
     * Starts the Docker; nothing for an agent that is gone.
     */
    public function handle(ActorResolver $actors, ProjectDockerRunner $docker): void
    {
        foreach ($actors->findActor($this->actorId) as $actor) {
            $docker->startFor($actor, $this->container);
        }
    }
}

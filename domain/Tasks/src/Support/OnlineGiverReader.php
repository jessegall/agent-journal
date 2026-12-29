<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use Domain\Tasks\Resources\TaskResource;

/**
 * Finds who gave a task, when a task taken back can go to it.
 */
final readonly class OnlineGiverReader
{
    public function __construct(private ActorResolver $actors, private PresenceReader $presence) {}

    /**
     * Who gave the task, when that was somebody else than its holder and is online.
     *
     * @param  TaskResource  $task
     * @return Option<Actor>
     */
    public function giverOf(TaskResource $task): Option
    {
        return $task->giverActorId
            ->filterNot(fn (string $giverId): bool => $task->holderActorId->select($giverId)->isDefined())
            ->filter($this->presence->isOnline(...))
            ->flatMap($this->actors->findActor(...));
    }
}

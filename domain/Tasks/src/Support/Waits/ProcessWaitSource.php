<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\Support\TaskAccess;
use Override;

/**
 * Lets a task wait for a process to end.
 */
final readonly class ProcessWaitSource implements TaskWaitSource
{
    public function __construct(
        private ProcessReader $processes,
        private UserActorType $users,
        private TaskAccess $access,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'process';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        $found = $this->processes->endsOf([$subjectId]);

        return Option::fromValue(array_first($found))
            ->filter(fn (ProcessObservation $seen): bool => $this->maySee($actor, $seen->process->actorId))
            ->map(self::targetOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        $targets = [];

        foreach ($this->processes->endsOf($subjectIds) as $seen) {
            $targets[$seen->process->id] = self::targetOf($seen);
        }

        return $targets;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new None();
    }

    /**
     * Whether the process is the actor's or of one below it, and every process for a user.
     */
    private function maySee(Actor $actor, string $ownerId): bool
    {
        return $this->users->includes($actor)
            || $ownerId === $actor->actorId()
            || $this->access->isAbove($actor->actorId(), $ownerId);
    }

    /**
     * The process as what is waited for.
     */
    private static function targetOf(ProcessObservation $seen): TaskWaitTarget
    {
        $process = $seen->process;

        return new TaskWaitTarget(
            $process->id,
            __('tasks.waits.process.line', ['number' => $process->number->getOrElse(0)]),
            __('tasks.waits.process.over', ['number' => $process->number->getOrElse(0)]),
            ! $process->status->isPending(),
        );
    }
}

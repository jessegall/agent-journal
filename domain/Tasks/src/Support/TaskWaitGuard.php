<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskWaitRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resolvers\TaskWaitResolver;

/**
 * The rules every change of a wait follows, whether one wait changes or several at once, and the walk that refuses a
 * wait that would close a cycle; run under the graph lock, so no other change moves the graph meanwhile.
 */
final readonly class TaskWaitGuard
{
    public const int MOST_TASKS_WALKED = 5000;

    public function __construct(
        private CurrentAuthorizer $authorizer,
        #[Resolver]
        private TaskWaitResolver $taskWaitResolver,
        #[Resolver]
        private TaskResolver $taskResolver,
    ) {}

    /**
     * Whether the current actor may change the waits of this task: it may edit it and the task has not ended.
     */
    public function canChange(Task $task): bool
    {
        $canEdit = $this->authorizer->isAuthorized($task, AccessType::Edit);

        return $canEdit && ! $task->status->hasEnded();
    }

    /**
     * A wait may be added only between two tasks, to a dependent that has neither ended nor started, once.
     *
     * @throws TaskMissing
     * @throws TaskWaitRefused
     */
    public function assertCanAdd(Task $dependent, Task|null $prerequisite, string $prerequisiteId): Task
    {
        if ($prerequisite === null) {
            throw TaskMissing::forId($prerequisiteId);
        }

        if ($dependent->id === $prerequisite->id) {
            throw TaskWaitRefused::onItself($dependent->number);
        }

        if ($dependent->status->hasEnded()) {
            throw TaskWaitRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        if ($dependent->status === TaskStatus::Started) {
            throw TaskWaitRefused::dependentStarted($dependent->number);
        }

        if ($this->taskWaitResolver->between($dependent->id, $prerequisite->id)->optional()->resolve()->getOrElse(null) !== null) {
            throw TaskWaitRefused::alreadyWaits($dependent->number, $prerequisite->number);
        }

        return $prerequisite;
    }

    /**
     * A wait may be removed only from a dependent that has not ended, and only when it exists.
     *
     * @throws TaskWaitRefused
     */
    public function existingToRemove(Task $dependent, string $prerequisiteId): TaskWait
    {
        if ($dependent->status->hasEnded()) {
            throw TaskWaitRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        $wait = $this->taskWaitResolver->between($dependent->id, $prerequisiteId)->optional()->resolve()->getOrElse(null);

        if ($wait === null) {
            throw TaskWaitRefused::noWait($dependent->number, $this->taskResolver->numberOf($prerequisiteId)->resolve());
        }

        return $wait;
    }

    /**
     * @throws TaskWaitRefused
     */
    public function assertNoCycle(Task $dependent, Task $prerequisite): void
    {
        $seen = [$prerequisite->id => true];
        $lastShown = [$prerequisite->id];

        while ($lastShown !== []) {
            $prerequisiteIds = $this->taskWaitResolver->prerequisiteIdsOf($lastShown, self::MOST_TASKS_WALKED)->resolve();
            $next = $this->notSeenYet($prerequisiteIds, $seen);

            $this->assertNotCycling($dependent, $prerequisite, $next);

            foreach ($next as $id) {
                $seen[$id] = true;
            }

            $this->assertNotTooDeep($dependent, $seen);

            $lastShown = $next;
        }
    }

    /**
     * @param  list<string>  $prerequisiteIds
     * @param  array<string, true>  $seen
     * @return list<string>
     */
    private function notSeenYet(array $prerequisiteIds, array $seen): array
    {
        $unseen = array_filter($prerequisiteIds, fn (string $id) => ! isset($seen[$id]));

        return array_values($unseen);
    }

    /** @param list<string> $next */
    private function assertNotCycling(Task $dependent, Task $prerequisite, array $next): void
    {
        if (in_array($dependent->id, $next, true)) {
            throw TaskWaitRefused::wouldCycle($dependent->number, $prerequisite->number);
        }
    }

    /** @param array<string, true> $seen */
    private function assertNotTooDeep(Task $dependent, array $seen): void
    {
        if (count($seen) > self::MOST_TASKS_WALKED) {
            throw TaskWaitRefused::tooDeep($dependent->number);
        }
    }
}

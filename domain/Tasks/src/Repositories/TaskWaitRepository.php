<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use Carbon\CarbonImmutable;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Contracts\TaskWaitRepository as TaskWaitResolverContract;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Dtos\TaskWaits;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;

/**
 * Reads the waits between tasks with a fixed number of queries: the waits, then the other tasks of the page in one
 * batch; each wait is judged by TaskWait's one rule.
 */
final readonly class TaskWaitRepository implements TaskWaitResolverContract
{
    public const int MOST_WAITS_SHOWN = 100;

    public function __construct(
        private CurrentActor $actors,
        private TaskVisibility $visibility,
    ) {}

    public function waitsOf(string $taskId): TaskWaits
    {
        $this->visibility->requireVisible($taskId);
        $waits = TaskWait::findWaitsOf($taskId, self::MOST_WAITS_SHOWN);
        $holds = TaskWait::findHoldersOf($taskId, self::MOST_WAITS_SHOWN);

        $ids = array_values([
            ...array_map(strval(...), $waits->pluck('prerequisite_task_id')->all()),
            ...array_map(strval(...), $holds->pluck('dependent_task_id')->all()),
        ]);

        $others = Task::findForIds($ids);

        $self = Task::findForId($taskId);

        $prerequisiteLinks = $waits->map(fn (TaskWait $wait) => self::linkOf(
            $wait,
            $others[$wait->prerequisite_task_id] ?? null,
            $wait->prerequisite_task_id,
            $others[$wait->prerequisite_task_id] ?? null,
        ));

        $waitsFor = array_values($prerequisiteLinks->all());

        $dependentLinks = $holds->map(fn (TaskWait $wait) => self::linkOf(
            $wait,
            $others[$wait->dependent_task_id] ?? null,
            $wait->dependent_task_id,
            $self,
        ));

        $holdsUp = array_values($dependentLinks->all());

        return new TaskWaits(
            $waitsFor,
            $holdsUp,
        );
    }

    public function withWaitsAmong(array $ids): array
    {
        $this->actors->actor();

        return TaskWait::resolveDependentIdsAmong($ids);
    }

    public function readyAmong(array $ids): array
    {
        $this->actors->actor();
        $waits = TaskWait::findWaitsOfTasks($ids);

        $prerequisites = Task::findForIds(
            array_values(array_map(strval(...), $waits->pluck('prerequisite_task_id')->all())),
        );

        $blocked = [];

        foreach ($waits as $wait) {
            if (! $wait->isSatisfiedBy(($prerequisites[$wait->prerequisite_task_id] ?? null)?->status)) {
                $blocked[$wait->dependent_task_id] = true;
            }
        }

        return array_values(array_filter($ids, fn (string $id) => ! isset($blocked[$id])));
    }

    /**
     * The link to the other task of the wait; the wait is judged by its prerequisite, whichever side is shown.
     */
    private static function linkOf(
        TaskWait $wait,
        Task|null $other,
        string $otherId,
        Task|null $prerequisite,
    ): TaskWaitLink {
        $number = $other?->number;
        $title = $other?->title;
        $status = $other?->status;
        $isSatisfied = $wait->isSatisfiedBy($prerequisite?->status);

        $skippedAt = self::skippedAt($wait);

        $skippedBy = self::skippedBy($wait);

        return new TaskWaitLink(
            $otherId,
            $number,
            $title,
            $status,
            $isSatisfied,
            $wait->skip_reason,
            $skippedAt,
            $skippedBy,
        );
    }

    private static function skippedAt(TaskWait $wait): CarbonImmutable|null
    {
        if ($wait->skipped_at === null) {
            return null;
        }

        return CarbonImmutable::parse($wait->skipped_at);
    }

    private static function skippedBy(TaskWait $wait): ActorReference|null
    {
        if ($wait->skipped_by_type === null || $wait->skipped_by_id === null) {
            return null;
        }

        return ActorReference::fromStored($wait->skipped_by_type, $wait->skipped_by_id);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Actors\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * A task's direct waits both ways: the tasks it waits for, and the tasks it holds up.
 *
 * @deprecated
 */
final class TaskDependencyRelationship extends Dto
{
    /**
     * @param  list<TaskDependencyLink>  $waitsFor
     * @param  list<TaskDependencyLink>  $holdsUp
     */
    public function __construct(
        public readonly array $waitsFor,
        public readonly array $holdsUp,
    ) {}

    /**
     * Who skipped each skipped wait, on either side.
     *
     * @return list<ActorReference>
     */
    public function skippedBy(): array
    {
        $skippedBy = array_map(fn (TaskDependencyLink $link) => $link->skippedBy, [
            ...$this->waitsFor,
            ...$this->holdsUp,
        ]);

        $actors = array_filter($skippedBy);

        return array_values($actors);
    }

    /**
     * The tasks it still waits for.
     *
     * @return list<string>
     */
    public function unmetTaskIds(): array
    {
        $unmet = collect($this->waitsFor)->reject(static fn (TaskDependencyLink $link) => $link->isSatisfied)->all();
        $taskIds = array_map(static fn (TaskDependencyLink $link) => $link->taskId, $unmet);

        return array_values($taskIds);
    }
}

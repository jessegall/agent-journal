<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationOptionData;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Lets a task wait for another task to end.
 */
final readonly class TaskEndWaitSource implements TaskWaitSource
{
    private const int CHOICES_LIMIT = 50;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'task';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        return Task::findById($subjectId)->map(self::targetOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        $options = [];

        foreach (Task::query()->notEnded()->newestNumberFirst()->limit(self::CHOICES_LIMIT)->get() as $record) {
            $options[] = CreationOptionData::from([
                'value' => "task:{$record->id}",
                'label' => "{$record->number} {$record->title}",
            ]);
        }

        return $options;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        return Task::query()->whereKey($subjectIds)->get()->keyBy('id')->map(self::targetOf(...))->all();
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
     * The task as what is waited for.
     */
    private static function targetOf(Task $task): TaskWaitTarget
    {
        return new TaskWaitTarget(
            $task->id,
            __('tasks.waits.task.line', ['number' => $task->number]),
            __('tasks.waits.task.over', ['number' => $task->number]),
            $task->hasEnded(),
            new Some($task->address()),
        );
    }
}

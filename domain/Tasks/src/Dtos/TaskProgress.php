<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * How far a set of tasks has got: how many are done, started, blocked, and how many there are.
 *
 * @deprecated
 */
final class TaskProgress extends Dto
{
    public function __construct(
        public readonly int $done,
        public readonly int $started,
        public readonly int $blocked,
        public readonly int $total,
        public readonly int $cancelled = 0,
    ) {}

    public static function none(): self
    {
        return new self(done: 0, started: 0, blocked: 0, total: 0);
    }

    public function plus(self $other): self
    {
        return new self(
            $this->done + $other->done,
            $this->started + $other->started,
            $this->blocked + $other->blocked,
            $this->total + $other->total,
            $this->cancelled + $other->cancelled,
        );
    }

    /**
     * How many tasks still need work: neither finished nor cancelled.
     */
    public function unfinished(): int
    {
        return $this->total - $this->done - $this->cancelled;
    }

    public function isComplete(): bool
    {
        return $this->done === $this->total;
    }

    /**
     * @param  array<array-key, int>  $byState  Counts by state value, omitting states with no tasks.
     */
    public static function progressOfStates(array $byState): self
    {
        $states = array_column(TaskStatus::cases(), 'value');
        $noTasks = array_fill_keys($states, 0);

        $taskCounts = [
            ...$noTasks,
            ...$byState,
        ];

        $total = array_sum($taskCounts);

        return new self(
            done: $taskCounts[TaskStatus::Finished->value],
            started: $taskCounts[TaskStatus::Started->value],
            blocked: $taskCounts[TaskStatus::Blocked->value],
            total: $total,
            cancelled: $taskCounts[TaskStatus::Cancelled->value],
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use Domain\Tasks\Models\Task;
use PhpOption\Option;
use RuntimeException;

/**
 * A wait between two tasks cannot change as asked; the message is safe to show to whoever asked.
 *
 * @deprecated
 */
final class TaskDependencyRefused extends RuntimeException implements CommandRefusal
{
    public static function onItself(int $number): self
    {
        return new self("Task {$number} cannot wait on itself.");
    }

    public static function wouldCycle(int $dependent, int $prerequisite): self
    {
        return new self(
            "Task {$dependent} cannot wait on task {$prerequisite}: task {$prerequisite} already waits on it.",
        );
    }

    public static function tooDeep(int $dependent): self
    {
        return new self("Task {$dependent} has too long a chain of waits to check for a cycle.");
    }

    public static function dependentEnded(int $number, string $state): self
    {
        return new self("Task {$number} is {$state}, so its waits no longer change.");
    }

    public static function dependentStarted(int $number): self
    {
        return new self("Task {$number} is being worked on, so it cannot start waiting now.");
    }

    public static function alreadyWaits(int $dependent, int $prerequisite): self
    {
        return new self("Task {$dependent} already waits on task {$prerequisite}.");
    }

    /**
     * @param  Option<Task>  $prerequisite
     */
    public static function noWait(int $dependent, Option $prerequisite): self
    {
        $name = self::nameOf($prerequisite);

        return new self("Task {$dependent} does not wait on {$name}.");
    }

    public static function notEditable(int $number): self
    {
        return new self("You may not change the waits of task {$number}, so none of these changes was made.");
    }

    /**
     * @param  Option<Task>  $prerequisite
     */
    public static function alreadySkipped(int $dependent, Option $prerequisite): self
    {
        $name = self::nameOf($prerequisite);

        return new self("The wait of task {$dependent} on {$name} is already skipped.");
    }

    /**
     * @param  Option<Task>  $task
     */
    private static function nameOf(Option $task): string
    {
        return $task->map(static fn (Task $found) => "task {$found->number}")->getOrElse('a removed task');
    }
}

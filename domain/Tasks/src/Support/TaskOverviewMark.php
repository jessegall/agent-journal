<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Illuminate\Support\Arr;

/**
 * Marks one version of a task's overview apart from another, so a task that has not changed need not be given again.
 */
final class TaskOverviewMark
{
    /**
     * The parts that change as a task is worked on, which the answer that starts it names itself.
     */
    private const array PARTS_OF_PROGRESS = ['status', 'next', 'holder', 'priority'];

    /**
     * The key the overview of the task is kept under.
     */
    public static function keyOf(string $taskId): string
    {
        return "task:{$taskId}";
    }

    /**
     * The mark of all that was written about the task.
     *
     * @param  array<string, mixed>  $overview
     * @return string
     */
    public static function of(array $overview): string
    {
        $written = Arr::except($overview, self::PARTS_OF_PROGRESS);

        return hash('xxh128', json_encode($written, JSON_THROW_ON_ERROR));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Records\Contracts\ChangeSource;
use Carbon\CarbonImmutable;
use Domain\Tasks\Models\Task;

/**
 * The tasks made or changed in a window, each with its title and state.
 */
final readonly class TaskChangeReader implements ChangeSource
{
    public const int CHANGE_LIMIT = 200;

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach (Task::findChangedBetween($from, $until, self::CHANGE_LIMIT) as $task) {
            $reference = "task {$task->number}";
            $changes[] = $task->changeSince($from, $reference, "{$task->title} ({$task->status->value})");
        }

        return $changes;
    }
}

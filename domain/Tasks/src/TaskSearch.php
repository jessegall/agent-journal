<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Tasks\Models\Task;
use PhpOption\Some;

/**
 * Finds the task records whose title holds the words.
 */
final readonly class TaskSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $taskRecords = Task::query()->matching($words)->limit($limit)->get();

        return array_values($taskRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a task.
     */
    private static function hitOf(Task $task): SearchHit
    {
        return new SearchHit(RecordReference::of($task), "#{$task->number} {$task->title}", Some::create($task->status->value));
    }
}

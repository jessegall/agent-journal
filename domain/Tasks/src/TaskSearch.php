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
        $taskRecords = Task::query()->containingWords($words)->limit($limit)->get();

        return array_values($taskRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a task.
     */
    private static function hitOf(Task $task): SearchHit
    {
        $address = route('tasks.show', $task->id);
        $record = RecordReference::of($task);
        $statusLine = Some::create($task->status->value);

        return new SearchHit(
            $record,
            "#{$task->number} {$task->title}",
            $statusLine,
            $address,
        );
    }
}

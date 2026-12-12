<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Finds the task records whose title holds the words.
 */
final readonly class TaskSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Task::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a task.
     */
    private static function hitOf(Task $task): SearchHit
    {
        return SearchHit::of($task, 'tasks.show', "#{$task->number} {$task->title}")->withLine($task->status->value);
    }
}

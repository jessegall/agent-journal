<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\RecordFactsSource;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Gives a task on another domain's page the facts it shows in a list of tasks.
 */
final readonly class TaskFactsSource implements RecordFactsSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function factsOf(string $type, array $recordIds): array
    {
        if ($recordIds === [] || $type !== RecordReference::to(Task::class, $recordIds[0])->type) {
            return [];
        }

        $facts = [];

        foreach (array_chunk(array_unique($recordIds), QueryLimit::RECORD_LIMIT) as $ids) {
            $tasks = Task::query()->with('holder')->withDecidedPriorities()->findMany($ids);

            foreach ($tasks as $task) {
                $facts[$task->id] = TaskListFacts::of($task);
            }
        }

        return $facts;
    }
}

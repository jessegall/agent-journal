<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Records\Contracts\ChangeSource;
use App\Support\Resolver\Attributes\Many;
use Carbon\CarbonImmutable;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;

/**
 * The tasks made or changed in a window, each with its title, and its state.
 *
 * @deprecated
 */
final readonly class TaskChangeSource implements ChangeSource
{
    /**
     * @param  TaskResolver<Collection<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private TaskResolver $tasks,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach ($this->tasks->changedBetween($from, $until)->resolve() as $task) {
            $reference = "task {$task->number}";
            $changes[] = $task->changeSince($from, $reference, "{$task->title} ({$task->status->value})");
        }

        return $changes;
    }
}

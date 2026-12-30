<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Models\Task;

/**
 * Takes back the notices that still wait for one agent about several tasks.
 */
final readonly class WithdrawTaskNotices implements Job
{
    /**
     * @param  string  $holderId
     * @param  list<string>  $taskIds
     */
    public function __construct(public string $holderId, public array $taskIds) {}

    /**
     * Takes the task notices back from the actor who had them.
     */
    public function handle(AgentsApi $agents): void
    {
        $sources = array_map(self::sourceOf(...), $this->taskIds);

        $agents->withdrawNotices($this->holderId, $sources);
    }

    /**
     * The source of the notice of a task.
     */
    private static function sourceOf(string $taskId): string
    {
        return RecordReference::to(Task::class, $taskId)->toText();
    }
}

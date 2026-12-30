<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TasksDomain;

/**
 * Work that several agents share, each with a task of its own.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class SharedTask
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * Gives every part the same new title.
     *
     * @param  list<string>  $taskIds
     * @param  string  $title
     */
    public function rename(array $taskIds, string $title): void
    {
        $newTitle = new Some($title);

        foreach ($taskIds as $taskId) {
            $this->tasks->change($taskId, title: $newTitle);
        }
    }

    /**
     * Takes one part off, with the reason.
     */
    public function takeOff(string $taskId, string $reason): void
    {
        $this->tasks->cancel($taskId, $reason);
    }
}

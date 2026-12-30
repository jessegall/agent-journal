<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\Journal\Seen;

/**
 * What a journal can be asserted on for tasks.
 */
final class TaskAssertableJournal extends AssertableJournal
{
    public function __construct(Seen $seen, private readonly TasksApi $tasks)
    {
        parent::__construct($seen);
    }

    /**
     * Asserts the task has the status.
     */
    public function assertTaskHasStatus(string $taskId, TaskStatus $status): self
    {
        Assert::assertSame($status, $this->tasks->findOrFailById($taskId)->status);

        return $this;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Fixtures;

use Domain\Tasks\Enums\TaskStartWaitEnd;
use PHPUnit\Framework\Assert;

/**
 * A task the test named, asserted in its own scope: how many runs it had and what it waits on.
 */
final readonly class TestTask
{
    public function __construct(private TaskFixtureBuilder $tasks, private string $name) {}

    public function assertRunCount(int $count): self
    {
        $taskRun = $this->tasks->taskCalled($this->name)->runs()->count();

        Assert::assertSame(
            $count,
            $taskRun,
        );

        return $this;
    }

    /**
     * The task waits on the named prerequisite, met or not, skipped or not.
     */
    public function assertWait(string $prerequisite, bool $isSatisfied, bool $isSkipped = false): self
    {
        $before = $this->tasks->taskCalled($prerequisite);

        $wait = $this->tasks->taskCalled($this->name)->waitOn($before->id)->getOrElse(null)
            ?? Assert::fail("{$this->name} does not wait on {$prerequisite}.");

        Assert::assertSame([$isSatisfied, $isSkipped], [$wait->isSatisfiedBy($before->status), $wait->isSkipped()]);

        return $this;
    }

    /**
     * The newest wait to start the task ended for this reason, or is still open.
     */
    public function assertStartWaitEnd(TaskStartWaitEnd|null $end = null): self
    {
        Assert::assertSame($end, $this->tasks->startWaitOf($this->name)->end_reason);

        return $this;
    }

    /**
     * How many agents keep an open wait to start the task.
     */
    public function assertOpenStartWaits(int $count): self
    {
        $open = $this->tasks->taskCalled($this->name)->startWaitsForReview()->open()->count();

        Assert::assertSame($count, $open);

        return $this;
    }
}

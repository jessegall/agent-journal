<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BlockTaskCommand::class)]
final class BlockTaskTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTasks;

    public function test_a_task_opens_at_the_second_of_two_tasks_it_waits_for(): void
    {
        [$task, $first, $second] = $this->heldTasks(3);

        $this->block($task, ["task:{$first}", "task:{$second}"]);

        $this->finish($first);

        $this->assertSame(TaskStatus::Blocked, $this->read($task)->status);

        $this->finish($second);

        $this->assertSame(TaskStatus::Open, $this->read($task)->status);
        $this->assertCount(0, $this->read($task)->waits);
        $this->assertCount(1, $this->read($task)->logs);
    }

    public function test_with_any_the_first_that_happens_opens_it(): void
    {
        [$task, $first, $second] = $this->heldTasks(3);

        $this->block($task, ["task:{$first}", "task:{$second}"], OpensWhen::Any);
        $this->finish($second);

        $this->assertSame(TaskStatus::Open, $this->read($task)->status);
    }

    public function test_a_chain_of_three_opens_one_after_the_other(): void
    {
        [$last, $middle, $first] = $this->heldTasks(3);

        $this->block($middle, ["task:{$first}"]);
        $this->block($last, ["task:{$middle}"]);
        $this->finish($first);

        $this->assertSame(TaskStatus::Open, $this->read($middle)->status);
        $this->assertSame(TaskStatus::Blocked, $this->read($last)->status);

        $this->finish($middle);

        $this->assertSame(TaskStatus::Open, $this->read($last)->status);
    }

    public function test_a_task_cannot_wait_for_one_that_waits_for_it(): void
    {
        [$one, $two, $three] = $this->heldTasks(3);

        $this->block($one, ["task:{$two}"]);
        $this->block($two, ["task:{$three}"]);

        $this->assertRefused(fn () => $this->block($three, ["task:{$one}"]));
    }

    public function test_what_is_over_already_or_not_there_is_refused(): void
    {
        [$task, $done] = $this->heldTasks(2);

        $this->finish($done);

        $this->assertRefused(fn () => $this->block($task, ["task:{$done}"]));
        $this->assertRefused(fn () => $this->block($task, ['task:01J00000000000000000000000']));
    }

    public function test_a_deleted_task_counts_as_over(): void
    {
        [$task, $awaited] = $this->heldTasks(2);

        $this->block($task, ["task:{$awaited}"]);
        $this->dispatch(new DeleteTaskCommand($awaited));

        $this->assertSame(TaskStatus::Open, $this->read($task)->status);
    }

    public function test_blocking_without_a_reason_is_refused(): void
    {
        [$task] = $this->heldTasks(1);

        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Blocked);

        $this->assertRefused(fn () => $this->dispatch(new UpdateTaskCommand($task, $data)));
    }

    public function test_an_agent_cannot_have_a_task_wait_for_a_command(): void
    {
        $task = $this->task()->id;
        $block = BlockTaskData::new('Needs the tests to pass', check: 'composer test');

        $this->assertRefused(fn () => $this->dispatch(new BlockTaskCommand($task, $block)));
    }

    /**
     * The ids of new tasks of one agent.
     *
     * @return list<string>
     */
    private function heldTasks(int $count): array
    {
        Queue::fake([StartWithNotice::class]);

        $ids = [];

        foreach (range(1, $count) as $ignored) {
            $ids[] = $this->task()->id;
        }

        return $ids;
    }

    /**
     * Blocks the task until the records are done.
     *
     * @param  string  $taskId
     * @param  list<string>  $waitsFor
     * @param  OpensWhen  $opensWhen
     */
    private function block(string $taskId, array $waitsFor, OpensWhen $opensWhen = OpensWhen::All): void
    {
        $data = BlockTaskData::new('Needs the socket', $waitsFor, opensWhen: $opensWhen);

        $this->dispatch(new BlockTaskCommand($taskId, $data));
    }

    /**
     * Marks the task done.
     */
    private function finish(string $taskId): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
    }

    /**
     * The task as it is now.
     */
    private function read(string $taskId): Task
    {
        return Task::query()->findOrFail($taskId);
    }

    /**
     * Asserts that the call is refused.
     */
    private function assertRefused(callable $call): void
    {
        try {
            $call();
            $this->fail('It was not refused.');
        } catch (DomainRefusal) {
            $this->addToAssertionCount(1);
        }
    }
}

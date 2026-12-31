<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Support\OpenTaskSource;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenTaskSource::class)]
final class OpenTaskSourceTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_only_the_holder_of_a_task_that_is_not_done_has_open_work(): void
    {
        $holderId = $this->newActor()->actorId();
        $idleId = $this->newActor()->actorId();
        $this->actor();

        $data = CreateTaskData::new(title: 'Read the routes', holder: $holderId);
        $task = $this->dispatch(new CreateTaskCommand($data));

        $source = new OpenTaskSource();

        $this->assertSame([$holderId], $source->actorIdsWithOpenWork([$holderId, $idleId]));

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        $this->assertSame([], $source->actorIdsWithOpenWork([$holderId, $idleId]));
    }

    public function test_only_a_blocked_task_that_waits_for_something_counts_as_awaited_work(): void
    {
        // The job that opens the task at its time would run at once.
        Queue::fake();

        $holderId = $this->newActor()->actorId();
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read', holder: $holderId)));
        $source = new OpenTaskSource();

        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('So.')));
        $this->assertSame([], $source->actorIdsWithAwaitedWork([$holderId]));

        $later = now()->addDay()->toIso8601String();
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Until then.', until: $later)));
        $this->assertSame([$holderId], $source->actorIdsWithAwaitedWork([$holderId]));
    }

    public function test_a_child_that_paused_with_a_blocked_task_still_gets_a_message_for_all_at_work(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read the routes')));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'I wait for the new branch.'));

        $send = fn (): TestResponse => $this->asActor(
            $parent,
            static fn (): TestResponse => JournalServer::tool(
                CreateManyMessagesTool::class,
                ['body' => 'The branch is there.', 'subagents' => true],
            ),
        );

        $send()->assertHasNoErrors()->assertSee('"sent":[]');

        $this->dispatch(new AssignTaskCommand($task->id, AssignTaskData::new($child->actorId())));
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('So.')));

        $send()->assertHasNoErrors()->assertSee(["\"name\":\"{$child->name}\"", '"leftOut":[]']);
    }
}

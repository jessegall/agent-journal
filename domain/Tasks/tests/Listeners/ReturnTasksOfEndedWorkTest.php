<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Listeners\ReturnTasksOfEndedWork;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReturnTasksOfEndedWork::class)]
final class ReturnTasksOfEndedWorkTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_open_tasks_of_a_subagent_go_to_its_parent_once_their_chat_is_archived(): void
    {
        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $actors = $this->app->make(ActorResolver::class);
        $parentActor = $actors->actorOf($parent->actorId);
        $childActor = $actors->actorOf($child->actorId);
        $create = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));
        $taskId = $this->asActor($parentActor, fn (): string => $this->dispatch($create)->id);
        $assign = new AssignTaskCommand($taskId, AssignTaskData::new($child->id));

        $this->asActor($parentActor, fn () => $this->dispatch($assign));

        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($childActor));

        $this->asActor($parentActor, fn () => $this->dispatch(new ArchiveInboxCommand($inboxId)));

        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($parentActor));
    }
}

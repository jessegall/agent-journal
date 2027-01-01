<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Listeners\ReleaseTasksOfDeletedHolder;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseTasksOfDeletedHolder::class)]
final class ReleaseTasksOfDeletedHolderTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_tasks_of_a_deleted_agent_are_for_anyone_and_those_of_a_child_go_to_its_parent(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $alone = $this->agentActor();
        $ofChild = $this->newTask('Fix the socket', $child->id);
        $ofAlone = $this->newTask('Fix the plug', $alone->id);

        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new()));
        $this->dispatch(new DeleteAgentCommand($alone->id, DeleteAgentData::new()));

        $this->assertTrue(Task::query()->findOrFail($ofChild)->isHeldBy($parent));
        $this->assertTrue(Task::query()->findOrFail($ofAlone)->holder_actor_id->isEmpty());
    }

    public function test_a_cleaned_up_agent_keeps_the_tasks_it_began_and_gives_back_the_one_it_never_started(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $untouched = $this->newTask('Fix the socket', $child->id);
        $started = $this->newTask('Fix the plug', $child->id);
        $this->move($child, $started, TaskStatus::Started);
        $testing = $this->newTask('Fix the lamp', $child->id);
        $this->move($child, $testing, TaskStatus::Started);
        $this->move($child, $testing, TaskStatus::Testing);

        $this->dispatch(new DismissAgentCommand($child->id));

        $this->assertTrue(Task::query()->findOrFail($untouched)->isHeldBy($parent));
        $this->assertTrue(Task::query()->findOrFail($started)->isHeldBy($child));
        $this->assertTrue(Task::query()->findOrFail($testing)->isHeldBy($child));
    }

    /**
     * The agent sets its task to the status.
     */
    private function move(Actor $agent, string $taskId, TaskStatus $status): void
    {
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus($status));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));
    }

    /**
     * The id of a new task of who acts now, for the holder.
     */
    private function newTask(string $title, string $holder): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}

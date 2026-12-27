<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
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

    /**
     * The id of a new task of who acts now, for the holder.
     */
    private function newTask(string $title, string $holder): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}

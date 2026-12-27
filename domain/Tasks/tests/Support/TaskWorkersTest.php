<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Comments\Tests\Support\SeedsComments;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskWorkers;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskWorkers::class)]
final class TaskWorkersTest extends EngineTestCase
{
    use SeedsComments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_the_agent_a_task_was_assigned_to_is_told(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $task = $this->taskOf($user);

        $this->dispatch(new AssignTaskCommand($task->id, AssignTaskData::new($agent->actorId())));

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, "task:{$task->id}")));
    }

    public function test_the_agent_that_gets_a_task_of_a_user_is_told_of_the_comments_on_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $task = $this->taskOf($user);
        $comment = $this->commentOf($user, "task:{$task->id}");

        $this->assertSame([], $this->toldOf($comment));

        $this->dispatch(new AssignTaskCommand($task->id, AssignTaskData::new($agent->actorId())));

        $this->assertSame([$agent->actorId()], $this->toldOf($comment));
    }

    /**
     * A task that belongs to the actor.
     */
    private function taskOf(Actor $owner): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Write the guide'));

        return $this->asActor($owner, fn (): TaskResource => $this->dispatch($command));
    }
}

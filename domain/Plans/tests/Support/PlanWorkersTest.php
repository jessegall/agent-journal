<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Comments\Tests\Support\SeedsComments;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Support\PlanWorkers;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanWorkers::class)]
final class PlanWorkersTest extends EngineTestCase
{
    use SeedsComments;
    use StartsPlans;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_the_agent_that_works_on_a_task_of_a_plan_is_told_of_a_comment_on_the_plan(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $task = $this->taskOf($agent);
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release it.')));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        $this->approvePlan($plan->id);
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $this->assertSame([$agent->actorId()], $this->toldOf($this->commentOf($user, "plan:{$plan->id}")));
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

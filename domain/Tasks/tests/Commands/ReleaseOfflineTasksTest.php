<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseOfflineTasksCommand::class)]
final class ReleaseOfflineTasksTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_task_goes_back_to_an_online_giver_and_else_needs_a_user(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $started = $this->taskFor($agent, 'Fix the plug')->id;
        $done = $this->taskFor($agent, 'Fix the login')->id;
        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
        ));
        $this->dispatch(new UpdateTaskCommand($done, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertSame(TaskStatus::Open, $this->taskNow($started)->status);
        $this->assertSame(TaskHolding::Lost, $this->taskNow($started)->holding);
        $this->assertTrue($this->taskNow($done)->isHeldBy($agent));
    }

    public function test_the_giver_gets_it_while_online_and_a_task_that_was_left_to_anyone_goes_to_anyone(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $given = $this->taskFor($agent)->id;
        $pooled = $this->unassignedTask()->id;
        $this->dispatch(new StartNextTaskCommand($agent->actorId()));
        $user = $this->userComesOnline();

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertTrue($this->taskNow($given)->isHeldBy($user));
        $this->assertTrue($this->taskNow($pooled)->isForAnyone());
    }
}

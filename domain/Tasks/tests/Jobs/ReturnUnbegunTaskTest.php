<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\ReturnUnbegunTask;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReturnUnbegunTask::class)]
final class ReturnUnbegunTaskTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_task_whose_agent_began_no_turn_goes_back_after_five_minutes(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        [$job, $taskId] = $this->handedTo($agent);

        $this->look($job);
        $early = $this->taskNow($taskId)->status;
        $this->travel(ReturnUnbegunTask::MINUTES + 1)->minutes();
        $this->look($job);

        $this->assertSame(TaskStatus::Started, $early);
        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_one_whose_agent_began_a_turn_stays(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        [$job, $taskId] = $this->handedTo($agent);
        $this->travel(1)->minutes();
        $this->workInRun($agent, $this->openInbox('Work', [$user, $agent])->id);
        $this->travel(ReturnUnbegunTask::MINUTES)->minutes();

        $this->look($job);

        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
    }

    /**
     * A task the agent was just handed, with the look planned for it.
     *
     * @return array{ReturnUnbegunTask, string}
     */
    private function handedTo(Actor $agent): array
    {
        $taskId = $this->taskFor($agent)->id;

        $this->dispatch(new StartNextTaskCommand($agent->actorId()));

        return [new ReturnUnbegunTask($taskId, $agent->actorId(), $this->taskNow($taskId)->holder_revision), $taskId];
    }

    /**
     * Looks as the queue does.
     */
    private function look(ReturnUnbegunTask $job): void
    {
        $this->app->call([$job, 'handle']);
    }
}

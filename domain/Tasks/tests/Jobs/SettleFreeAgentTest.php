<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleFreeAgent::class)]
final class SettleFreeAgentTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsOnlineAgents;

    public function test_a_free_agent_with_a_task_started_is_woken_for_it_and_takes_no_other(): void
    {
        $this->holdHandOuts();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        $this->actor();
        $agent = $this->onlineAgent();
        $started = $this->taskFor($agent)->id;
        $open = $this->taskFor($agent, 'Fix the plug')->id;
        $command = new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));

        $this->settle($agent);

        $news = $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted);
        $this->assertCount(1, $news);
        $this->assertSame(TaskStatus::Open, $this->taskNow($open)->status);
    }

    public function test_an_agent_that_takes_no_new_tasks_is_neither_woken_nor_given_one(): void
    {
        $this->holdHandOuts();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        $this->actor();
        $agent = $this->onlineAgent();
        $started = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));
        $open = $this->taskFor($agent, 'Fix the plug')->id;
        $this->switchNewTasks($agent, false);

        $this->settle($agent);

        $this->assertCount(0, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
        $this->assertSame(TaskStatus::Started, $this->taskNow($started)->status);
        $this->assertSame(TaskStatus::Open, $this->taskNow($open)->status);
    }

    public function test_a_free_agent_with_nothing_started_is_given_its_next_task(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;

        $this->settle($agent);

        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
    }

    public function test_an_agent_in_a_turn_is_left_alone(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $this->workInRun($agent, $this->openInbox('Work', [$user, $agent])->id);

        $this->settle($agent);

        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_a_turn_that_failed_counts_as_no_return(): void
    {
        $this->holdHandOuts();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));
        $run = $this->workInRun($agent, $this->openInbox('Work', [$user, $agent])->id);
        $this->dispatch(new EndDriverRunCommand($run->id, hasFailed: true));

        $this->settle($agent);

        $this->assertCount(0, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
    }

    /**
     * Looks after the agent as the queue does once its turn is over.
     */
    private function settle(Actor $agent): void
    {
        $this->app->call([new SettleFreeAgent($agent->actorId()), 'handle']);
    }
}

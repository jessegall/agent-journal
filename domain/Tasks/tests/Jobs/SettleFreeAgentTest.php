<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\RestartDroppedAgent;
use Domain\Core\Agents\Models\AgentRestart;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

    public function test_an_agent_that_still_owes_an_answer_is_woken_for_its_task_and_given_no_other(): void
    {
        $this->holdHandOuts();
        Queue::fake([ReplyToMessage::class, StartWithNotice::class, DeliverNotice::class]);
        // Faked before the first command, so the command bus hands its jobs to the fake.
        $jobs = Bus::fake([NotifyTaskChange::class]);
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $started = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));
        $open = $this->taskFor($agent, 'Fix the plug')->id;
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        // The message comes in a turn that then ends, so no start of the agent is still to come.
        $run = $this->workInRun($agent, $inboxId);
        $messageId = $this->domain(InboxesApi::class)->send($inboxId, 'Which one?')->id;
        $this->asActor($agent, fn () => $this->dispatch(new ReadMessagesCommand([$inboxId], [$messageId => 1])));
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->settle($agent);

        $this->assertNotEmpty($jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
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

    public function test_an_agent_whose_program_dies_is_started_by_the_rule_and_not_woken_at_once(): void
    {
        [$agent, $inboxId] = $this->agentAtStartedTask();
        $jobs = Bus::fake([NotifyTaskChange::class]);

        $this->killProgramOf($agent, $inboxId);
        AgentRestart::query()->forActorId($agent->actorId())->delete();
        $this->settle($agent);

        $this->assertCount(0, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));

        $this->killProgramOf($agent, $inboxId);
        $this->startDroppedAfter($agent, 11);
        $this->killProgramOf($agent, $inboxId);
        $this->startDroppedAfter($agent, 61);

        $this->assertSame(2, AgentRestart::query()->sole()->tries);
        $this->assertCount(0, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
    }

    #[WritesRecords('the three tries made, which would each take a whole run here')]
    public function test_an_agent_that_dies_after_the_last_try_is_given_up_and_not_woken(): void
    {
        [$agent, $inboxId] = $this->agentAtStartedTask();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        DB::table('agent_restarts')->insert([
            'id' => (string) Str::ulid(),
            'actor_id' => $agent->actorId(),
            'run_id' => (string) Str::ulid(),
            'tries' => 3,
        ]);

        $this->killProgramOf($agent, $inboxId);
        $this->settle($agent);

        $this->assertTrue(AgentRestart::query()->sole()->given_up_at->isDefined());
        $this->assertCount(0, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
    }

    /**
     * An online agent with a started task, and the inbox it works in.
     *
     * @return array{Actor, string}
     */
    private function agentAtStartedTask(): array
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));

        return [$agent, $this->openInbox('Talk', [$user, $agent])->id];
    }

    /**
     * Ends the program of the agent in the middle of a turn, with no error from it.
     */
    private function killProgramOf(Actor $agent, string $inboxId): void
    {
        $run = $this->workInRun($agent, $inboxId);
        $call = new HookCall('UserPromptSubmit', [], ToolType::Other);

        $this->asActor($agent, fn () => $this->dispatch(new ReceiveHookCallCommand($run->id, $call)));
        $this->dispatch(new EndDriverRunCommand($run->id));
    }

    /**
     * Makes the try of the agent once the seconds passed.
     */
    private function startDroppedAfter(Actor $agent, int $seconds): void
    {
        $this->travel($seconds)->seconds();

        $this->app->call([new RestartDroppedAgent($agent->actorId()), 'handle']);
    }

    /**
     * Looks after the agent as the queue does once its turn is over.
     */
    private function settle(Actor $agent): void
    {
        $this->app->call([new SettleFreeAgent($agent->actorId()), 'handle']);
    }
}

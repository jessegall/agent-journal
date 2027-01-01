<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Goals\Priority;
use App\Engine\Options\None;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(NextTaskState::class)]
final class NextTaskStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    /**
     * The most queries a stop of an agent with a started task asks, as many as a refused one always did.
     */
    private const int MOST_QUERIES = 8;

    public function test_a_stop_with_a_task_started_is_refused_once_and_then_passes(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_an_agent_with_a_task_in_testing_is_reminded_once_and_can_complete_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Check the socket');
        $testing = new UpdateTaskCommand($task->id, UpdateTaskData::new(status: TaskStatus::Testing));

        $this->asActor($agent, fn (): TaskResource => $this->dispatch($testing));

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $second = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);

        $reason = $refused->reason->getOrElse('');

        $this->assertStringContainsString('task:'.$task->id, $reason);
        $this->assertStringContainsString('tasks_update', $reason);
        $this->assertNotSame(HookDecision::Deny, $second->decision);
        $this->assertSame(TaskStatus::Testing, Task::query()->whereKey($task->id)->sole()->status);

        $data = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'The socket stayed up.');
        $finished = new UpdateTaskCommand($task->id, $data);

        $this->asActor($agent, fn (): TaskResource => $this->dispatch($finished));

        $after = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $after->decision);
        $this->assertSame(TaskStatus::Completed, Task::query()->whereKey($task->id)->sole()->status);
    }

    public function test_an_agent_that_takes_no_new_tasks_is_never_refused_its_stop(): void
    {
        $agent = $this->agentWithStartedTask();
        $agentId = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->first()->id;

        $this->dispatch(new UpdateAgentCommand($agentId, UpdateAgentData::new(takesNewTasks: false)));

        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_a_stop_after_another_states_refusal_is_still_refused_for_a_started_task(): void
    {
        $agent = $this->agentWithStartedTask();

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
    }

    public function test_a_stop_that_passes_while_the_agent_waits_for_a_process_does_not_count_as_refused(): void
    {
        Queue::fake([DeliverNotice::class]);

        $agent = $this->agentWithStartedTask();
        $inboxId = $this->openInbox('Work', [$agent])->id;
        $processId = $this->backgroundProcessOf($agent, $inboxId, 'the test suite', 'npm test');

        $this->asActor($agent, fn () => $this->dispatch(new AwaitProcessCommand($processId, new None())));

        $waiting = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->finishProcess($processId, 0);

        $this->callHook($agent, 'PostToolUse', ToolType::Journal);

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertSame(HookDecision::Allow, $waiting->decision);
        $this->assertSame(HookDecision::Deny, $refused->decision);
    }

    public function test_an_agent_may_stop_while_one_it_started_is_at_work_and_is_woken_by_its_answer(): void
    {
        $this->actor();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $task = $this->taskOf($parent, 'Ship the poster');

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $waiting = $this->dispatch(new ListenHookCommand($parent->actorId(), $this->stopCall(false)));

        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'The poster is done.', $briefId));

        $after = $this->dispatch(new ListenHookCommand($parent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $waiting->decision);
        $this->assertSame(HookDecision::Deny, $after->decision);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $parent->actorId,
        );
    }

    public function test_a_stop_asks_no_more_queries_while_an_agent_it_started_is_at_work(): void
    {
        $this->actor();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        [$parent] = $this->assignedFamily();

        $task = $this->taskOf($parent, 'Ship the poster');

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $stop = new ListenHookCommand($parent->actorId(), $this->stopCall(false));

        $first = $this->questionsOf(fn () => $this->dispatch($stop));
        $second = $this->questionsOf(fn () => $this->dispatch($stop));

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($first));
        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($second));
    }

    public function test_a_stop_with_no_task_started_passes(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    public function test_a_stop_with_an_open_task_of_its_own_is_refused_until_it_stops_twice_without_work(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Write the guide', Priority::High);

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->callHook($agent, 'PostToolUse', ToolType::Read);

        $refusedAgain = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString((string) $task->number, $refused->reason->getOrElse(''));
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertSame(HookDecision::Deny, $refusedAgain->decision);
    }

    public function test_an_idle_agent_is_told_of_its_next_task_each_time_a_user_ends_one(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->openInbox('Work', $user, $agent);

        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Completed);

        $this->journal->dispatched([
            'first' => fn (): TaskResource => $this->taskOf($agent, 'Fix the socket'),
            'next' => fn (): TaskResource => $this->taskOf($agent, 'Write the docs', Priority::High),
            'last' => fn (): TaskResource => $this->taskOf($agent, 'Fix the login'),
            fn (array $earlier) => new UpdateTaskCommand($earlier['first']->id, $data),
        ], function (AgentAssertableJournal $journal) use ($agent): void {
            $journal->assertAgentIsAtWork($agent)->assertNobodyElseIsAtWork($agent);
        });

        $next = Task::query()->where('title', 'Write the docs')->sole();
        $last = Task::query()->where('title', 'Fix the login')->sole();

        $this->dispatch(new UpdateTaskCommand($next->id, $data));

        $notice = $this->toolRequestOf($agent)->context->getOrElse('');

        $this->assertStringContainsString($last->id, $notice);
        $this->assertStringNotContainsString($next->id, $notice);
    }

    public function test_an_agent_that_starts_the_task_its_stop_was_refused_for_may_stop_right_after(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->taskOf($agent, 'Write the guide');
        $start = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $refused = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->asActor($agent, fn () => $this->dispatch($start));

        $this->linesAfter($agent, ToolType::Journal);

        $passed = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(true)));

        $this->linesAfter($agent, ToolType::Shell);

        $refusedAgain = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertSame(HookDecision::Deny, $refusedAgain->decision);
    }

    public function test_an_agent_with_a_bunch_of_tasks_from_another_agent_is_sent_to_the_next_one_once(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->taskFrom($parent, $child, 'Fix the socket');

        $refused = $this->dispatch(new ListenHookCommand($child->actorId(), $this->stopCall(false)));
        $passed = $this->dispatch(new ListenHookCommand($child->actorId(), $this->stopCall(false)));

        $this->assertStringContainsString('Fix the socket', $refused->reason->getOrElse(''));
        $this->assertStringNotContainsString('Fix the socket', $passed->reason->getOrElse(''));
    }

    public function test_an_agent_that_finished_a_task_is_handed_the_open_one_with_the_highest_priority(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $normal = $this->taskOf($agent, 'Write the docs');
        $high = $this->taskOf($agent, 'Fix the login', Priority::High);

        $this->finishStartedTaskOf($agent);

        $lines = $this->linesAfter($agent, ToolType::Journal);

        $this->assertStringContainsString('Fix the login', $lines);
        $this->assertStringContainsString('task_overview', $lines);
        $this->assertStringNotContainsString($high->brief->get(), $lines);
        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($high->id)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($normal->id)->status);
        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
    }

    public function test_a_message_that_names_a_task_changes_nothing(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $named = $this->taskOf($agent, 'Write the docs');
        $urgent = $this->taskOf($agent, 'Fix the login', Priority::High);

        $this->writeTo($agent, "Next is task:{$named->id}.");
        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($urgent->id)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($named->id)->status);
    }

    public function test_an_agent_with_another_task_started_or_that_chooses_itself_is_handed_none(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $other = $this->taskOf($agent, 'Write the docs');

        $this->dispatch(new UpdateTaskCommand($other->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        $open = $this->taskOf($agent, 'Fix the login');

        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $this->dispatch(new UpdateSettingCommand(TasksRootState::AGENTS_CHOOSE, true));

        $this->finishStartedTaskOf($agent);
        $this->linesAfter($agent, ToolType::Journal);

        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_task_given_to_another_agent_is_not_started_by_itself(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $open = $this->taskOf($agent, 'Write the docs');
        $other = $this->agentActor();

        $this->finishStartedTaskOf($agent);

        $this->dispatch(new AssignTaskCommand($open->id, AssignTaskData::new($other->actorId())));

        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_change_of_a_finished_task_starts_no_other(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $finished = Task::query()->heldBy($agent->actorId())->sole();

        $this->finishStartedTaskOf($agent);

        $this->linesAfter($agent, ToolType::Journal);

        $open = $this->taskOf($agent, 'Write the docs');

        $this->dispatch(new UpdateTaskCommand($finished->id, UpdateTaskData::new(outcome: 'Fixed.')));

        $this->assertSame('', $this->linesAfter($agent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($open->id)->status);
    }

    public function test_a_parent_that_finishes_a_task_of_its_child_is_handed_none_itself(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $parentTask = $this->taskOf($parent, 'Write the docs');
        $task = $this->taskOf($child, 'Fix the socket');
        $finish = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($parent, fn () => $this->dispatch($finish));

        $this->assertSame('', $this->linesAfter($parent, ToolType::Journal));
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($parentTask->id)->status);
    }

    public function test_it_comes_with_a_task_that_ended_and_leaves_once_the_next_one_is_handed_out(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);

        $this->taskOf($agent, 'Write the docs');

        $this->assertFalse($this->isOnStackOf($agent, NextTaskState::class));

        $this->finishStartedTaskOf($agent);

        $this->assertTrue($this->isOnStackOf($agent, NextTaskState::class));

        $this->linesAfter($agent, ToolType::Journal);

        $this->assertFalse($this->isOnStackOf($agent, NextTaskState::class));
    }

    public function test_it_comes_with_a_refused_stop_and_leaves_once_the_agent_worked(): void
    {
        $agent = $this->agentWithStartedTask();

        $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
        $this->linesAfter($agent, ToolType::Journal);

        $this->assertTrue($this->isOnStackOf($agent, NextTaskState::class));

        $this->linesAfter($agent, ToolType::Shell);

        $this->assertFalse($this->isOnStackOf($agent, NextTaskState::class));
    }

    public function test_an_agent_without_a_task_of_its_own_takes_one_nobody_has(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $free = $this->freeTask('Write the docs');

        $this->finishStartedTaskOf($agent);

        $this->linesAfter($agent, ToolType::Journal);

        $taken = Task::query()->findOrFail($free->id);

        $this->assertSame(TaskStatus::Started, $taken->status);
        $this->assertSame($agent->actorId(), $taken->holder_actor_id->get());
    }

    public function test_an_agent_that_does_work_another_gave_it_takes_no_task_nobody_has(): void
    {
        $this->actor();

        [, $child] = $this->assignedFamily();
        $free = $this->freeTask('Write the docs');

        $handed = $this->dispatch(new StartNextTaskCommand($child->actorId()));

        $this->assertTrue($handed->isEmpty());
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($free->id)->status);
    }

    public function test_an_unassigned_critical_task_goes_before_the_own_high_one_and_each_of_two_takes_its_own(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentActor();

        $this->taskOf($first, 'Fix the socket', Priority::High);

        $free = $this->freeTask('Fix the login', Priority::Critical);
        $other = $this->freeTask('Write the docs');

        $taken = $this->dispatch(new StartNextTaskCommand($first->actorId()))->get();
        $next = $this->dispatch(new StartNextTaskCommand($second->actorId()))->get();

        $this->assertSame($free->id, $taken->id);
        $this->assertSame($other->id, $next->id);
    }

    public function test_a_task_of_another_agent_is_never_taken(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->taskOf($this->agentActor(), 'Fix the login');

        $this->assertTrue($this->dispatch(new StartNextTaskCommand($agent->actorId()))->isEmpty());
    }

    /**
     * A task nobody has, outside every project, simple enough for every model.
     */
    private function freeTask(string $title, Priority $priority = Priority::Normal): TaskResource
    {
        $data = CreateTaskData::new(
            title: $title,
            priority: $priority->value,
            holder: TaskReceivers::ANYONE,
            project: ProjectRecords::NO_PROJECT,
            complexity: 1,
        );

        return $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * Writes a message to the agent as the signed-in user, without starting a turn of the agent.
     */
    private function writeTo(Actor $agent, string $text): void
    {
        Queue::fake([ReplyToMessage::class, StartWithNotice::class]);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($inboxes->openDirect($this->actor(), $agent)->id, $text);
    }

    /**
     * The name the agent goes by.
     */
    private function nameOf(Actor $agent): string
    {
        return $this->app->make(ActorNameReader::class)->nameOf($agent->actorId());
    }
}

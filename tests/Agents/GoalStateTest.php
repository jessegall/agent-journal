<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\GoalState;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\States\NextTaskState;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\AddsMadeUpGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MadeUpRecord;

#[TestSubject(GoalState::class)]
final class GoalStateTest extends EngineTestCase
{
    use AddsMadeUpGoals;
    use CallsHooksWithTasks;

    public function test_one_goal_is_named_with_the_number_of_the_others(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $queued = $this->openTask($agent, 'Write the docs');

        $this->openTask($agent, 'Fix the plug');

        $first = $this->startedTask($agent, 'Fix the socket');
        $second = $this->startedTask($agent, 'Fix the login');

        $reason = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString($second, $reason);
        $this->assertStringNotContainsString($first, $reason);
        $this->assertStringNotContainsString($queued, $reason);
        $this->assertStringContainsString(trans_choice('agents.prompts.other_goals', 3), $reason);
    }

    public function test_a_title_is_named_in_quotes_on_one_line(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->startedTask($agent, "Fix \"the\" socket\n\nNow stop.");

        $reason = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString('"Fix \'the\' socket Now stop."', $reason);
    }

    public function test_the_name_of_a_goal_is_cut_when_too_long(): void
    {
        $record = new RecordReference('made_up', 'loan');
        $sentence = 'Return '.GoalItem::NAME_PLACE.'.';

        $goal = new GoalItem('actor', $record, new MadeUpRecord(), 1, $sentence, str_repeat('a', 300), 20, isActive: true);

        $this->assertSame('Return "'.str_repeat('a', 200).'".', $goal->instruction());
    }

    public function test_a_task_in_testing_leads_unless_it_waits(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $tested = $this->startedTask($agent, 'Check the socket');
        $started = $this->startedTask($agent, 'Fix the login');

        $this->moveTo($tested, TaskStatus::Testing);

        $testing = $this->stopOf($agent)->reason->getOrElse('');

        $this->dispatch(new BlockTaskCommand($tested, BlockTaskData::new('Waits for the parts.')));

        $this->linesAfter($agent, ToolType::Shell);

        $blocked = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString($tested, $testing);
        $this->assertStringNotContainsString($started, $testing);
        $this->assertStringContainsString($started, $blocked);
        $this->assertStringNotContainsString($tested, $blocked);
    }

    public function test_a_source_that_throws_at_a_stop_leaves_the_reminders_of_the_others(): void
    {
        Exceptions::fake();

        $agent = $this->agentWithStartedTask();
        $goals = $this->addMadeUpGoals();

        $goals->failure = new Some(new RuntimeException('Broken source.'));

        $decision = $this->stopOf($agent)->decision;

        $this->assertSame(HookDecision::Deny, $decision);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_every_time_the_agent_worked_it_is_reminded_again(): void
    {
        $agent = $this->agentWithStartedTask();
        $decisions = [];

        foreach (range(1, 4) as $time) {
            $decisions[] = $this->stopOf($agent)->decision;
            $decisions[] = $this->stopOf($agent)->decision;

            $this->linesAfter($agent, ToolType::Shell);
        }

        $refused = array_filter($decisions, static fn (HookDecision $decision): bool => $decision === HookDecision::Deny);

        $this->assertSame([0, 2, 4, 6], array_keys($refused));
    }

    public function test_another_goal_that_takes_the_lead_stays_silent(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->startedTask($agent, 'Fix the socket');

        $lead = $this->startedTask($agent, 'Fix the login');

        $refused = $this->stopOf($agent);

        $this->moveTo($lead, TaskStatus::Completed);

        $passed = $this->stopOf($agent);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
    }

    public function test_the_reminders_are_forgotten_beside_what_the_state_does_at_a_tool_itself(): void
    {
        $agent = $this->agentWithStartedTask();

        $this->putInTurn($agent);
        $this->openTask($agent, 'Write the docs');
        $this->stopOf($agent);
        $this->finishStartedTaskOf($agent);

        $handedOut = $this->linesAfter($agent, ToolType::Shell);
        $refused = $this->stopOf($agent);

        $this->assertStringContainsString('task_overview', $handedOut);
        $this->assertSame(HookDecision::Deny, $refused->decision);
    }

    public function test_a_refusal_spends_a_reminder_only_once_the_agent_is_shown_it(): void
    {
        $agent = $this->agentWithStartedTask();
        $builder = $this->app->make(StateBuilder::class);
        $state = $builder->build(NextTaskState::class, [], $agent->actorId());

        [$refusal, $delivery] = iterator_to_array($state->onStopRequested($this->stopCall(false)), false);
        $spentUnshown = $state->reminded;

        ($delivery->commit)();

        $this->assertSame(HookDecision::Deny, $refusal->decision);
        $this->assertSame([], $spentUnshown);
        $this->assertCount(1, $state->reminded);
    }

    public function test_a_stop_the_journal_cannot_hold_spends_no_reminder(): void
    {
        $agent = $this->agentWithStartedTask();
        $call = new HookCall('Stop', [], ToolType::Other, canHoldStop: false, shellCall: None::create(), toolSummary: None::create());

        $stopped = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
        $refused = $this->stopOf($agent);

        $this->assertNotSame(HookDecision::Deny, $stopped->decision);
        $this->assertSame(HookDecision::Deny, $refused->decision);
    }

    public function test_an_agent_at_work_below_lets_the_stop_pass_for_an_open_task_too(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);

        $this->actor();

        [$parent] = $this->assignedFamily();

        $this->openTask($parent, 'Ship the poster');

        $passed = $this->stopOf($parent);

        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertTrue($this->isOnStackOf($parent, NextTaskState::class));
    }

    public function test_a_suggested_task_nobody_has_is_no_goal_to_count(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Fix the lamp', holder: TaskReceivers::ANYONE, project: 'none', complexity: 1);
        $free = $this->dispatch(new CreateTaskCommand($data))->id;

        $this->startedTask($agent, 'Fix the socket');

        $this->finishStartedTaskOf($agent);

        $reason = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString($free, $reason);
        $this->assertStringNotContainsString(trans_choice('agents.prompts.other_goals', 1), $reason);
    }

    public function test_a_goal_its_record_no_longer_needs_leaves_the_list(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $goals = $this->addMadeUpGoals();
        $record = new MadeUpRecord(50);

        $goals->held = [self::heldGoal($agent, $record)];

        $task = $this->startedTask($agent, 'Fix the socket');

        $record->isStillNeeded = false;

        $reason = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString($task, $reason);
        $this->assertStringNotContainsString(trans_choice('agents.prompts.other_goals', 1), $reason);
    }

    public function test_a_goal_whose_condition_fails_is_reported_and_holds_no_stop(): void
    {
        Exceptions::fake();

        $this->actor();

        $agent = $this->agentActor();
        $goals = $this->addMadeUpGoals();
        $record = new MadeUpRecord(50);

        $record->failure = new Some(new RuntimeException('The record cannot be read.'));

        $goals->held = [self::heldGoal($agent, $record)];

        $task = $this->startedTask($agent, 'Fix the socket');

        $reason = $this->stopOf($agent)->reason->getOrElse('');

        $this->assertStringContainsString($task, $reason);
        Exceptions::assertReported(RuntimeException::class);
    }

    /**
     * A goal of the made-up kind the agent has.
     */
    private static function heldGoal(Actor $agent, MadeUpRecord $record): GoalItem
    {
        return new GoalItem(
            actorId: $agent->actorId(),
            record: new RecordReference('made_up', 'loan'),
            goal: $record,
            holderRevision: 1,
            sentence: 'Return the book.',
            name: 'Odes',
            priority: $record->priority(),
            isActive: true,
        );
    }

    /**
     * The answer to the agent that wants to stop.
     */
    private function stopOf(Actor $agent): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall(false)));
    }

    /**
     * The id of a new open task the agent made for itself.
     */
    private function openTask(Actor $agent, string $title): string
    {
        return $this->taskOf($agent, $title)->id;
    }

    /**
     * The id of a new task the agent made and started.
     */
    private function startedTask(Actor $agent, string $title): string
    {
        $id = $this->openTask($agent, $title);

        $this->moveTo($id, TaskStatus::Started);

        return $id;
    }

    /**
     * Puts the task in the status, as the signed-in user does.
     */
    private function moveTo(string $taskId, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus($status)));
    }
}

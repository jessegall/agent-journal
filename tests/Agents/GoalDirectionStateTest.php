<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Options\None;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Core\Agents\States\GoalDirectionState;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Tests\Support\Attributes\TestSubject;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Tests\Support\EngineTestCase;

#[TestSubject(GoalDirectionState::class)]
final class GoalDirectionStateTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    public function test_after_the_answer_a_task_never_shown_comes_back_with_its_whole_brief(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);

        $asked = $this->ask($agent);
        $this->answerAs($agent, $asked);
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Your goal is now: Task', $back);
        $this->assertStringContainsString('Do it well.', $back);
    }

    public function test_a_brief_too_long_to_give_is_named_with_how_to_read_it(): void
    {
        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Read it all', brief: str_repeat('Long. ', 2_000));
        $task = $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)));
        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
        $this->putInTurn($agent);

        $this->answerAs($agent, $this->ask($agent));
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Read its brief with task_overview.', $back);
        $this->assertStringNotContainsString('Long. Long.', $back);

        $read = new HookCall(
            'PostToolUse',
            ['tool_input' => ['task' => $task->id]],
            ToolType::Journal,
            shellCall: None::create(),
            toolSummary: None::create(),
            toolName: Some::create('mcp__journal__task_overview'),
        );
        $this->dispatch(new ListenHookCommand($agent->actorId(), $read));
        $this->answerAs($agent, $this->ask($agent));
        $again = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Continue with Task', $again);
    }

    public function test_a_task_already_shown_is_only_named_after_the_next_answer(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $this->answerAs($agent, $this->ask($agent));
        $this->requestTool($agent, ToolType::Shell);

        $this->answerAs($agent, $this->ask($agent));
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Continue with Task', $back);
        $this->assertStringNotContainsString('Do it well.', $back);
    }

    public function test_a_brief_the_overview_gave_is_only_named_after_the_answer(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $asked = $this->ask($agent);

        $this->callHook($agent, 'SessionStart', ToolType::Other);
        $this->readOverview($agent, isFailed: false);
        $this->answerAs($agent, $asked);
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Continue with Task', $back);
        $this->assertStringNotContainsString('Do it well.', $back);
    }

    public function test_a_failed_overview_counts_for_nothing(): void
    {
        $agent = $this->agentWithStartedTask();
        $this->putInTurn($agent);
        $asked = $this->ask($agent);

        $this->callHook($agent, 'SessionStart', ToolType::Other);
        $this->readOverview($agent, isFailed: true);
        $this->answerAs($agent, $asked);
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString('Do it well.', $back);
    }

    public function test_a_task_closed_meanwhile_is_not_the_one_the_agent_is_sent_back_to(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $refunds = $this->startedTask($agent, 'Check refunds');
        $this->putInTurn($agent);
        $this->readOverview($agent, isFailed: false);
        $receipts = $this->startedTask($agent, 'Check receipts');
        $asked = $this->ask($agent);

        $this->dispatch(new UpdateTaskCommand($receipts, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        $this->answerAs($agent, $asked);
        $back = $this->requestTool($agent, ToolType::Shell)->context->getOrElse('');

        $this->assertNotSame($refunds, $receipts);
        $this->assertStringContainsString('Continue with Task', $back);
        $this->assertStringContainsString('Check refunds', $back);
        $this->assertStringNotContainsString('Check receipts', $back);
    }

    public function test_an_answer_in_closing_words_locks_no_tool_when_the_stop_is_refused_for_a_task(): void
    {
        $agent = $this->agentWithStartedTask();
        $inbox = $this->openInbox('Receipts', [$this->actor(), $agent]);
        $messageId = $this->domain(InboxesApi::class)->send($inbox->id, 'Which one?')->id;
        $this->workInRun($agent, $inbox->id);
        $this->asActor($agent, fn (): mixed => $this->dispatch(
            new ReadMessagesCommand([$inbox->id], [$messageId => 1]),
        ));

        $call = new HookCall('Stop', ['last_assistant_message' => 'The blue one.'], ToolType::Other);
        $stop = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
        $decisions = array_map(
            fn (): HookDecision => $this->requestTool($agent, ToolType::Shell)->decision,
            range(1, 12),
        );

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    /**
     * The agent creates a task and starts it; gives back its id.
     */
    private function startedTask(Actor $agent, string $title): string
    {
        $task = $this->taskOf($agent, $title);

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        return $task->id;
    }

    /**
     * The agent's overview tool ends.
     */
    private function readOverview(Actor $agent, bool $isFailed): void
    {
        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Journal,
            isFailedTool: $isFailed,
            toolName: new Some('mcp__journal__'.ReadOverviewTool::NAME),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * The user writes to the agent in the chat of its turn, and the agent is shown it.
     *
     * @param  Actor  $agent
     * @return array{string, string}
     */
    private function ask(Actor $agent): array
    {
        $inbox = $this->openInbox('Receipts', [$this->actor(), $agent]);

        $this->workInRun($agent, $inbox->id);

        $messageId = $this->domain(InboxesApi::class)->send($inbox->id, 'Does the total include tax?')->id;
        $read = new ReadMessagesCommand([$inbox->id], [$messageId => 1]);

        $this->asActor($agent, fn (): mixed => $this->dispatch($read));
        $this->requestTool($agent, ToolType::Shell);

        return [$inbox->id, $messageId];
    }

    /**
     * The agent answers the message of the chat.
     *
     * @param  Actor  $agent
     * @param  array{string, string}  $asked
     */
    private function answerAs(Actor $agent, array $asked): void
    {
        [$inboxId, $messageId] = $asked;
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($agent, static fn (): mixed => $inboxes->send($inboxId, 'Yes.', new Some($messageId)));
    }
}

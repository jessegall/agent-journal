<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Models\AgentRestart;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Events\AgentSessionEnded;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\RestartState;
use App\Deprecated\States\StartPayloads\RestartStart;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use App\Deprecated\Support\Inputs\Data\ToolResult;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Docker\AgentContainerRecording;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The restart state on the real engine: it notifies the agent to end its turn until a reply held it, lets five calls run
 * and refuses the sixth, ends the turn's run once its time is up, applies the restart when the turn ends and finishes
 * with it, and fails the restart when the session ends first.
 */
#[TestsState(RestartState::class)]
final class RestartStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_restarts', 'session_turns'];

    private string $turnId;

    protected function setUp(): void
    {
        parent::setUp();

        // The turn started no container, so ending its run finds none to kill.
        new AgentContainerRecording()->install();
        $this->journal->owner()->agent('Writer')->useServerClockAt(CarbonImmutable::now());
        $request = TurnRequest::forSession($this->journal->sessionCalled('Writer'), 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $this->turnId = $request->id;
        $agentId = $this->journal->agentCalled('Writer')->id;
        $this->journal->asOwner(new RestartAgentCommand($agentId, [RestartSetting::Model]));
    }

    public function test_the_request_to_stop_comes_until_a_reply_held_it(): void
    {
        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->prompt(fn (StateAssert $state) => $state->notifies('core.restart.asked')->where('isNotified', true))
            ->contextCompacted(fn (StateAssert $state) => $state->notifies('core.restart.asked')));
    }

    public function test_five_calls_run_and_the_sixth_is_refused(): void
    {
        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->shell('ls', fn (StateAssert $state) => $state->isLive())
            ->toolFinished('ls', fn (StateAssert $state) => $state->isLive())
            ->toolFinished('ls -a', fn (StateAssert $state) => $state->isLive())
            ->toolFinished('ls -l', fn (StateAssert $state) => $state->isLive())
            ->toolFinished('ls -la', fn (StateAssert $state) => $state->isLive())
            ->toolFinished('pwd', fn (StateAssert $state) => $state->isLive())
            ->shell('composer update', fn (StateAssert $state) => $state->replies(ReplyType::Deny)));
    }

    public function test_a_version_one_restart_remembers_admission_and_counts_each_finished_pair_once(): void
    {
        $session = $this->journal->sessionCalled('Writer')->target;
        $first = new HookIdentity($session->agentId, $session->sessionId, 'same-id', 'first-digest');
        $different = new HookIdentity($session->agentId, $session->sessionId, 'same-id', 'new-digest');
        $shell = new ShellCommand('pwd', ShellDialect::Sh, ParseOutcome::Complete, []);
        $replay = new ShellCommandRequested($first, $shell, '/');
        $newInput = new ShellCommandRequested($different, $shell, '/');
        $arguments = new DriverToolInput(['command' => 'pwd']);
        $tool = new ToolResult('shell', ToolOutcome::Succeeded, $arguments);
        $finished = new ToolFinished($first, $tool);
        $type = RegisteredStateType::named(RestartState::TYPE, RestartState::class, 1);
        $builder = $this->app->make(StateBuilder::class);
        $stored = StatePropertyAccess::of($this->restartState());
        $stored['passedCalls'] = ['same-id:first-digest'];
        $stored['ranCalls'] = ['same-id:first-digest', 'second:input', 'third:input', 'fourth:input'];

        $restored = $builder->restore($type, $stored);
        self::assertInstanceOf(RestartState::class, $restored);
        $restored->onToolFinished($finished);
        $belowLimit = $restored->behaviours()[0];
        self::assertInstanceOf(PreventsToolUse::class, $belowLimit);
        self::assertSame(ReplyType::Delegate, $belowLimit->onShellCommandRequested($newInput)->replyType());

        $stored['ranCalls'][] = 'fifth:input';
        $atLimit = $builder->restore($type, $stored)->behaviours()[0];
        self::assertInstanceOf(PreventsToolUse::class, $atLimit);
        self::assertSame(ReplyType::Delegate, $atLimit->onShellCommandRequested($replay)->replyType());
        self::assertSame(ReplyType::Deny, $atLimit->onShellCommandRequested($newInput)->replyType());
    }

    public function test_the_turns_run_is_ended_once_its_time_is_up(): void
    {
        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->tick(fn (StateAssert $state) => $state->isLive()));
        $this->assertSame(RestartStage::Waiting, $this->restart()->stage);

        $due = CarbonImmutable::now()->addSeconds(AgentRestart::KILL_SECOND_LIMIT + 1);
        $this->journal->moveServerClockTo($due);
        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->tick(fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(RestartStage::Stopping, $this->restart()->stage);
    }

    public function test_the_turns_end_applies_the_restart_and_finishes_the_state(): void
    {
        $sessionId = $this->journal->sessionCalled('Writer')->id;
        $ended = new SessionTurnRecorded($this->turnId, $sessionId, SessionTurnStatus::Exited);

        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->event($ended, fn (StateAssert $state) => $state->isFinished()));

        $this->assertSame(RestartStage::Restarted, $this->restart()->stage);
    }

    public function test_a_session_that_ends_first_fails_the_restart(): void
    {
        $ended = new AgentSessionEnded($this->journal->sessionCalled('Writer')->id);

        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->event($ended, fn (StateAssert $state) => $state->isFinished()));

        $this->assertSame(RestartStage::Failed, $this->restart()->stage);
    }

    private function restart(): AgentRestart
    {
        return AgentRestart::query()->sole();
    }

    private function restartState(): RestartState
    {
        $restart = $this->restart();
        $target = $this->journal->sessionCalled('Writer')->target;

        return new RestartState(new RestartStart($target, $restart->id, $this->turnId, $restart->kill_due_at));
    }
}

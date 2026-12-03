<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\AgentSessionEnded;
use App\Sessions\Events\SessionTurnRecorded;
use App\States\RestartState;
use App\States\StartPayloads\RestartStart;
use Carbon\CarbonImmutable;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The restart state on the real engine: it notifies the agent to end its turn until a reply held it, lets five calls run
 * and refuses the sixth, ends the turn's run once its time is up, applies the restart when the turn ends and finishes
 * with it, and fails the restart when the session ends first.
 */
#[TestsState(RestartState::class)]
final class RestartStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_restarts', 'session_turns'];

    private string $turnId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->useServerClockAt(CarbonImmutable::now());
        $request = TurnRequest::forSession($this->journal->sessionCalled('Writer'), 'Go on.', []);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));
        $this->turnId = $request->id;
        $agentId = $this->journal->agentCalled('Writer')->id;
        $this->journal->asOwner(new RestartAgentCommand($agentId, [RestartSetting::Model]));
    }

    public function test_the_ask_to_stop_comes_until_a_reply_held_it(): void
    {
        $this->journal->stateOn('Writer', $this->restartState(), fn (StateHandle $restart) => $restart
            ->prompt(fn (StateAssert $state) => $state->notifies('core.restart.asked')->where('isTold', true))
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

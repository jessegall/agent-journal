<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Events\AgentRestartFailed;
use App\Agents\Events\AgentRestartRequested;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStop;
use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Enums\TurnStatus;
use App\Deprecated\Sessions\Events\ProviderSessionRecoveryChosen;
use App\Deprecated\Sessions\Events\SessionTurnPromptAccepted;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\Sessions\Events\TerminalSessionRegistered;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\States\RestartState;
use App\Deprecated\States\StartPayloads\RestartStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\TurnState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The turn state keeps the work waiting for its session and runs one turn at a time: new work while a turn runs waits
 * for it, a failed turn puts its work back to try again, and work whose turns failed past the limit is parked. A turn
 * that exits with no work left records the agent's stop; a subagent's closing words reach its parent once a turn.
 */
#[TestsState(TurnState::class)]
final class TurnStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops', 'turn_dispatches'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_new_work_runs_one_turn_and_more_work_waits_for_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event($this->work('message:2'), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(1, TurnDispatch::query()->count());
    }

    public function test_a_queued_turn_shows_the_session_starting_before_a_worker_takes_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(TurnStatus::Starting, $this->journal->sessionCalled('Writer')->refresh()->turn_status);
    }

    public function test_a_failed_turn_puts_its_work_back_until_the_limit_then_holds_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        foreach (range(1, TurnState::RETRY_LIMIT + 1) as $failure) {
            $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
                ->event($this->failed($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));
        }

        $this->assertSame(TurnState::RETRY_LIMIT + 1, TurnDispatch::query()->count());
    }

    public function test_a_turn_whose_outcome_is_unknown_holds_its_work_and_the_same_work_is_not_taken_again(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event($this->outcomeUnknown($this->lastRequestId()), fn (StateAssert $state) => $state->isLive())
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(1, TurnDispatch::query()->count());
    }

    public function test_work_held_after_its_last_try_runs_again_once_the_owner_chooses_how_the_session_goes_on(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        foreach (range(1, TurnState::RETRY_LIMIT + 1) as $failure) {
            $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
                ->event($this->failed($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));
        }

        $chosen = new ProviderSessionRecoveryChosen($this->journal->sessionCalled('Writer')->id, true);
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($chosen, fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(TurnState::RETRY_LIMIT + 2, TurnDispatch::query()->count());
    }

    public function test_a_turn_that_exits_without_its_prompt_handed_in_tries_its_work_again(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event($this->ended($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(2, TurnDispatch::query()->count());
    }

    public function test_a_turn_whose_prompt_was_handed_in_is_done_with_its_work(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event(
                new SessionTurnPromptAccepted($this->lastRequestId(), $this->journal->sessionCalled('Writer')->id),
                fn (StateAssert $state) => $state->isLive(),
            )
            ->event($this->ended($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(1, TurnDispatch::query()->count());
    }

    public function test_a_turn_that_exits_with_no_work_left_records_the_agents_stop_once(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event(
                new SessionTurnPromptAccepted($this->lastRequestId(), $this->journal->sessionCalled('Writer')->id),
                fn (StateAssert $state) => $state->isLive(),
            ));
        $turnId = $this->lastRequestId();

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->ended($turnId), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame([$turnId], AgentStop::query()->pluck('id')->all());
    }

    public function test_a_subagents_closing_words_go_in_its_name_into_the_inbox_it_shares_with_its_parent_when_it_stops(): void
    {
        [$brief, $reply, $closing] = ['Count to five.', '1, 2, 3, 4, 5', 'Counted to five.'];
        $this->journal->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Scribe', $brief);
        $session = $this->journal->sessionCalled('Scribe');

        // The brief the dispatch sent is the turn's work already.
        $this->journal->stateOn('Scribe', $this->turnState('Scribe'), fn (StateHandle $turns) => $turns
            ->event(
                new SessionTurnPromptAccepted($this->lastRequestId(), $session->id),
                fn (StateAssert $state) => $state->isLive(),
            ));
        $turnId = $this->lastRequestId();
        // A brief left unread or unanswered refuses the stop, and a refused stop never ends the turn.
        $this->journal->runAs('Scribe', new ReadUnreadMessagesCommand());
        $inbox = $this->journal->agentCalled('Scribe')->parentInbox()->get();
        $this->journal->runAs('Scribe', new SendMessageCommand($inbox->id, $reply, 1));

        $this->journal->stateOn('Scribe', $this->turnState('Scribe'), fn (StateHandle $turns) => $turns
            ->steps([SessionHook::stop($turnId, $closing)], fn (StateAssert $state) => $state->isLive())
            ->event($this->ended($turnId, 'Scribe'), fn (StateAssert $state) => $state->isLive()));

        $messages = Message::query()->inInbox($inbox->id)->inNumberOrder()->get();
        $this->assertSame([$brief, $reply, $closing], $messages->pluck('body')->all());
        $this->assertTrue($messages->last()->sender->isSameAs(ActorReference::of($this->journal->agentCalled('Scribe'))));
    }

    public function test_a_restart_requested_while_a_turn_runs_starts_the_restart_state(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));
        $requested = $this->restartRequested($this->lastRequestId());

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($requested, fn (StateAssert $state) => $state->pushed($this->restartState($requested))));
    }

    public function test_work_waits_while_a_restart_is_open_and_runs_once_it_is_applied(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));
        $turnId = $this->lastRequestId();
        $requested = $this->restartRequested();

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($requested, fn (StateAssert $state) => $state->isLive())
            ->event($this->work('message:2'), fn (StateAssert $state) => $state->isLive())
            ->event($this->ended($turnId), fn (StateAssert $state) => $state->isLive()));
        $this->assertSame(1, TurnDispatch::query()->count());

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->restartApplied($requested), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(2, TurnDispatch::query()->count());
        $this->assertSame(0, AgentStop::query()->count());
    }

    public function test_a_failed_restart_lets_the_waiting_work_run(): void
    {
        $requested = $this->restartRequested();
        $session = $this->journal->sessionCalled('Writer');
        $failed = new AgentRestartFailed($requested->restartId, $session->agent_id, $session->id);

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($requested, fn (StateAssert $state) => $state->isLive())
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));
        $this->assertSame(0, TurnDispatch::query()->count());

        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($failed, fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(1, TurnDispatch::query()->count());
    }

    private function restartRequested(string|null $turnId = null): AgentRestartRequested
    {
        $session = $this->journal->sessionCalled('Writer');
        $restartId = Str::lower((string) Str::ulid());
        $killDueAt = CarbonImmutable::now()->addSeconds(AgentRestart::KILL_SECOND_LIMIT);

        return new AgentRestartRequested($restartId, $session->agent_id, $session->id, $turnId, $killDueAt);
    }

    private function restartApplied(AgentRestartRequested $requested): AgentRestartApplied
    {
        return new AgentRestartApplied($requested->restartId, $requested->agentId, $requested->sessionId);
    }

    private function restartState(AgentRestartRequested $requested): RestartState
    {
        $target = $this->journal->sessionCalled('Writer')->target;

        return new RestartState(new RestartStart($target, $requested->restartId, (string) $requested->turnId, $requested->killDueAt));
    }

    public function test_a_prompt_typed_in_a_terminal_session_opens_a_running_turn_that_its_stop_closes(): void
    {
        $session = $this->terminalSession('Chat');

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->event(new TerminalSessionRegistered($session->id, 'folder'), fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::prompt('Fix the build.')], fn (StateAssert $state) => $state->isLive()));
        $turn = AgentSessionResolver::one($session->id)->resolve()->liveTurn;

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->steps([SessionHook::stop((string) $turn?->id)], fn (StateAssert $state) => $state->isLive()));

        $this->assertNotNull($turn?->prompt_accepted_at);
        $this->assertSame(SessionTurnStatus::Exited, $turn->refresh()->status);
    }

    public function test_a_second_prompt_typed_while_a_terminal_turn_runs_keeps_that_turn_and_its_prompt(): void
    {
        $session = $this->terminalSession('Chat');

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->event(new TerminalSessionRegistered($session->id, 'folder'), fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::prompt('Fix the build.')], fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::prompt('Also run the tests.')], fn (StateAssert $state) => $state->isLive()));
        $turn = AgentSessionResolver::one($session->id)->resolve()->liveTurn;

        $this->assertCount(1, $session->turns()->get());
        $this->assertTrue($turn?->isPromptOf('Fix the build.'));
    }

    public function test_a_running_turn_keeps_when_its_driver_was_ready_and_when_its_reply_was_delivered(): void
    {
        $session = $this->terminalSession('Chat');

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->steps([SessionHook::sessionStarted()], fn (StateAssert $state) => $state->isLive())
            ->event(new TerminalSessionRegistered($session->id, 'folder'), fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::prompt('Fix the build.')], fn (StateAssert $state) => $state->isLive()));
        $turn = AgentSessionResolver::one($session->id)->resolve()->liveTurn;
        $turnId = (string) $turn?->id;

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->steps([SessionHook::sessionStarted()], fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::stop($turnId, 'The build passes.')], fn (StateAssert $state) => $state->isLive()));

        $stages = $turn?->refresh();
        $this->assertNotNull($stages?->driver_ready_at);
        $this->assertNotNull($stages->reply_delivered_at);
    }

    public function test_work_for_a_terminal_session_is_never_run_by_the_journal_but_offered_once_at_its_stop(): void
    {
        $session = $this->terminalSession('Chat');
        $work = new TurnWorkArrived($session->agent_id, $session->id, 'message:1', 'Read your new messages.');

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->event(new TerminalSessionRegistered($session->id, 'folder'), fn (StateAssert $state) => $state->isLive())
            ->event($work, fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::prompt('Fix the build.')], fn (StateAssert $state) => $state->isLive()));
        $turn = AgentSessionResolver::one($session->id)->resolve()->liveTurn;

        $this->journal->stateOn('Chat', $this->turnState('Chat'), fn (StateHandle $turns) => $turns
            ->steps([SessionHook::stop((string) $turn?->id)], fn (StateAssert $state) => $state->refuses($work->prompt))
            ->event($work, fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::stop((string) $turn?->id)], fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(0, TurnDispatch::query()->count());
        $this->assertSame(SessionTurnStatus::Exited, $turn?->refresh()->status);
    }

    private function terminalSession(string $agent): AgentSession
    {
        return $this->journal->idleAgent($agent)->startSession($agent, $agent, 'terminal-claude')->sessionOf($agent);
    }

    private function ended(string $turnId, string $agent = 'Writer'): SessionTurnRecorded
    {
        return new SessionTurnRecorded($turnId, $this->journal->sessionCalled($agent)->id, SessionTurnStatus::Exited);
    }

    private function work(string $originKey): TurnWorkArrived
    {
        $session = $this->journal->sessionCalled('Writer');

        return new TurnWorkArrived($session->agent_id, $session->id, $originKey, 'Read your new messages.');
    }

    private function failed(string $turnId): SessionTurnRecorded
    {
        return new SessionTurnRecorded($turnId, $this->journal->sessionCalled('Writer')->id, SessionTurnStatus::Failed);
    }

    private function outcomeUnknown(string $turnId): SessionTurnRecorded
    {
        $sessionId = $this->journal->sessionCalled('Writer')->id;

        return new SessionTurnRecorded($turnId, $sessionId, SessionTurnStatus::OutcomeUnknown);
    }

    private function lastRequestId(): string
    {
        return (string) TurnDispatch::query()->orderByDesc('id')->value('id');
    }

    private function turnState(string $agent = 'Writer'): TurnState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            TurnState::class,
            new SessionStart($this->journal->sessionCalled($agent)->target),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

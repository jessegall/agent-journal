<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Jobs\RunSession;
use App\Agents\Models\AgentStop;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnStatus;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\TurnWorkArrived;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\States\TurnState;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The turn state keeps the work waiting for its session and runs one turn at a time: new work while a turn runs waits
 * for it, a failed turn puts its work back to try again, and work whose turns failed past the limit is parked.
 */
#[TestsState(TurnState::class)]
final class TurnStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([RunSession::class]);
        $this->journal->owner()->agent('Writer');
    }

    public function test_new_work_runs_one_turn_and_more_work_waits_for_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event($this->work('message:2'), fn (StateAssert $state) => $state->isLive()));

        Bus::assertDispatchedTimes(RunSession::class, 1);
    }

    public function test_a_queued_turn_shows_the_session_starting_before_a_worker_takes_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        $this->assertSame(TurnStatus::Starting, $this->journal->sessionCalled('Writer')->refresh()->turn_status);
    }

    public function test_a_failed_turn_puts_its_work_back_until_the_limit_then_parks_it(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive()));

        foreach (range(1, TurnState::RETRY_LIMIT + 1) as $failure) {
            $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
                ->event($this->failed($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));
        }

        Bus::assertDispatchedTimes(RunSession::class, TurnState::RETRY_LIMIT + 1);
    }

    public function test_a_turn_that_exits_without_its_prompt_handed_in_tries_its_work_again(): void
    {
        $this->journal->stateOn('Writer', $this->turnState(), fn (StateHandle $turns) => $turns
            ->event($this->work('message:1'), fn (StateAssert $state) => $state->isLive())
            ->event($this->ended($this->lastRequestId()), fn (StateAssert $state) => $state->isLive()));

        Bus::assertDispatchedTimes(RunSession::class, 2);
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

        Bus::assertDispatchedTimes(RunSession::class, 1);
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

    private function ended(string $turnId): SessionTurnRecorded
    {
        return new SessionTurnRecorded($turnId, $this->journal->sessionCalled('Writer')->id, SessionTurnStatus::Exited);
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

    private function lastRequestId(): string
    {
        return Bus::dispatched(RunSession::class)->last()->request->id;
    }

    private function turnState(): TurnState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            TurnState::class,
            new SessionStart($this->journal->sessionCalled('Writer')->target),
        );
    }
}

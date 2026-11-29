<?php

declare(strict_types=1);

namespace Tests\States;

use App\Asks\Commands\OfferNextAsk\OfferNextAskCommand;
use App\Events\Asks\AskClosed;
use App\Events\Asks\AskLevelAssigned;
use App\Models\Asks\AskLevel;
use App\Stacks\AgentState;
use App\Stacks\AnswerAskState;
use App\Stacks\StartPayloads\AskLevelStart;
use App\Stacks\States;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The answer-ask state on the real engine: it waits on its level until its ask closes, which offers the holder the next
 * ask, or until the ask moves to another level; another ask's close or level changes nothing.
 */
#[TestsState(AnswerAskState::class)]
final class AnswerAskStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string ASK = 'ask-1';

    private const string LEVEL = 'level-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->agent('Other')->pushState('Writer', $this->answering());
    }

    public function test_its_ask_moving_to_another_level_ends_it(): void
    {
        $this->journal->stateOn('Writer', $this->answering(), fn (StateHandle $answering) => $answering
            ->event(
                new AskLevelAssigned(self::ASK, self::LEVEL, 'question', $this->journal->actorCalled('Writer')),
                fn (StateAssert $state) => $state->isLive(),
            )
            ->event(
                new AskLevelAssigned('ask-2', 'level-3', 'question', $this->journal->actorCalled('Other')),
                fn (StateAssert $state) => $state->isLive(),
            )
            ->event(
                new AskLevelAssigned(self::ASK, 'level-2', 'question', $this->journal->actorCalled('Other')),
                fn (StateAssert $state) => $state->isFinished(),
            ));
    }

    public function test_its_ask_closing_ends_it_and_offers_the_holder_the_next_ask(): void
    {
        $this->journal->recordCommands()->stateOn('Writer', $this->answering(), fn (StateHandle $answering) => $answering
            ->event(new AskClosed('ask-2', 'question'), fn (StateAssert $state) => $state->isLive())
            ->event(new AskClosed(self::ASK, 'question'), fn (StateAssert $state) => $state->isFinished()));

        $this->journal->assertDispatched(OfferNextAskCommand::class, ['levelId' => self::LEVEL]);
    }

    /**
     * The state of a level held in memory only: it keeps what it needs of the level in its own values.
     */
    private function answering(): AgentState
    {
        $level = new AskLevel();
        $level->id = self::LEVEL;
        $level->ask_id = self::ASK;
        $level->version = 1;

        return $this->app->make(States::class)->make(new AskLevelStart($level));
    }
}

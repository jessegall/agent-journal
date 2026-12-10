<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\States;

use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use Domain\Questions\Events\QuestionAnswerRead;
use Domain\Questions\Support\States\AwaitQuestionAnswerState;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;
use Domain\Questions\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * An answer the asker has not read keeps asking the agent to read it, and ends only when the asker read the answered
 * question; a fact about another question leaves it waiting.
 */
#[TestsState(AwaitQuestionAnswerState::class)]
final class AwaitQuestionAnswerStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'agent_stacks',
        'shell_receipts',
    ];

    private const string QUESTION = '01m7y41pesrb3jvbxmhd5ssfer';

    public function test_the_answer_waits_until_its_asker_read_it(): void
    {
        $this->journal->owner()->agent('Writer')->pushState('Writer', $this->awaiting());

        $this->journal->stateOn('Writer', $this->awaiting(), fn (StateHandle $answer) => $answer
            ->event(new QuestionAnswerRead('notice-2', 'another-question'), fn (StateAssert $state) => $state->isLive())
            ->event(new QuestionAnswerRead('notice-1', self::QUESTION), fn (StateAssert $state) => $state->isFinished()));
    }

    private function awaiting(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(new QuestionAnswerStart(self::QUESTION));
    }
}

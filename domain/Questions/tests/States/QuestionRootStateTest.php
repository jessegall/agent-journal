<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\States;

use App\States\StateBuilder;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Support\States\QuestionRootState;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Domain\Questions\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * The answer to an agent's question goes on that agent's running stack, where it waits until the agent reads it.
 */
#[TestsState(QuestionRootState::class)]
final class QuestionRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['questions', 'agent_stacks', 'shell_receipts'];

    public function test_the_answer_waits_on_the_asking_agents_stack(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $question = $this->journal->fixtures(QuestionFixtureBuilder::class)
            ->createQuestion('Database', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Planner', 'Owner');

        $this->journal->run(new AnswerQuestionCommand($question->id, 'Postgres'));

        $answer = $this->app->make(StateBuilder::class)->make(new QuestionAnswerStart($question->id));
        $this->journal->stateOn('Planner', $answer, fn (StateHandle $waiting) => $waiting);
    }
}

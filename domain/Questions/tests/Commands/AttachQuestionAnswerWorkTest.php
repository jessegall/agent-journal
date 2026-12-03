<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\States\StateBuilder;
use Domain\Questions\Commands\AttachQuestionAnswerWork\AttachQuestionAnswerWorkCommand;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;
use Domain\Questions\Tests\Fixtures\QuestionFixtures;
use Domain\Questions\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * The answer to an agent's question goes on that agent's running stack, where it waits until the agent reads it.
 */
#[TestsCommand(AttachQuestionAnswerWorkCommand::class)]
final class AttachQuestionAnswerWorkTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['questions', 'agent_stacks', 'shell_receipts'];

    public function test_the_answer_waits_on_the_asking_agents_stack(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $question = $this->journal->fixtures(QuestionFixtures::class)
            ->createQuestion('Database', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Planner', 'Owner');

        $this->journal->run(new AttachQuestionAnswerWorkCommand($question->id));

        $answer = $this->app->make(StateBuilder::class)->make(new QuestionAnswerStart($question->id));
        $this->journal->stateOn('Planner', $answer, fn (StateHandle $waiting) => $waiting);
    }
}

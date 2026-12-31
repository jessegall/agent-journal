<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerQuestionTool::class)]
final class AnswerQuestionToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsQuestions;

    public function test_the_question_gets_its_answer(): void
    {
        $question = $this->question();

        JournalServer::tool(AnswerQuestionTool::class, [
            'question' => $question->id,
            'answer' => 'Postgres.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'answer' => 'Postgres.',
        ]);
    }

    public function test_an_agent_is_refused_an_answer_to_a_question_for_a_user(): void
    {
        $data = CreateQuestionData::new('Release to main?', 'It can not be undone.', answerer: QuestionAnswerer::User);
        $this->actor();
        $question = $this->dispatch(new CreateQuestionCommand($data));

        $this->asActor($this->agentActor(), static function () use ($question): void {
            JournalServer::tool(AnswerQuestionTool::class, [
                'question' => $question->id,
                'answer' => 'Yes.',
            ])->assertHasErrors([__('questions.refused.user_only', ['number' => $question->number])]);
        });

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'status' => 'open',
        ]);
    }
}

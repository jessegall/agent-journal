<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerQuestionTool::class)]
final class AnswerQuestionToolTest extends EngineTestCase
{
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
}

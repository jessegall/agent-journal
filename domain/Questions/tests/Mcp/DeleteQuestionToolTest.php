<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteQuestionTool::class)]
final class DeleteQuestionToolTest extends EngineTestCase
{
    use SeedsQuestions;

    public function test_the_question_goes(): void
    {
        $question = $this->question();

        JournalServer::tool(DeleteQuestionTool::class, ['question' => $question->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }
}

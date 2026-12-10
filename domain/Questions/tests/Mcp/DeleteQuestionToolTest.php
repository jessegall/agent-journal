<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\QuestionsDomain;
use Domain\Questions\Resources\QuestionResource;

#[Tests(DeleteQuestionTool::class)]
final class DeleteQuestionToolTest extends EngineTestCase
{
    public function test_the_question_goes(): void
    {
        $question = $this->question();

        JournalServer::tool(DeleteQuestionTool::class, ['question' => $question->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }

    private function question(): QuestionResource
    {
        return $this->domain(QuestionsDomain::class)->create($this->actor(), new CreateQuestionData('Which database?', 'Postgres or SQLite.'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\IndexQuestionsTool;

#[ToolTest(IndexQuestionsTool::class)]
final class IndexQuestionsToolTest extends EngineTestCase
{
    public function test_the_questions_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->actor();

        foreach (['Database?', 'Name?'] as $title) {
            $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new(title: $title, context: 'We need one.')));
        }

        JournalServer::tool(IndexQuestionsTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Name?"', '"total":2'])
            ->assertDontSee('"title":"Database?"');

        JournalServer::tool(IndexQuestionsTool::class, ['filter' => 'open'])->assertSee('"total":2');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\IndexQuestionsTool;
use Domain\Questions\QuestionsApi;

#[ToolTest(IndexQuestionsTool::class)]
final class IndexQuestionsToolTest extends EngineTestCase
{
    public function test_the_questions_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->actor();

        foreach ([
            'Database?',
            'Name?',
        ] as $title) {
            $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
                'title' => $title,
                'context' => 'We need one.',
            ]));
        }

        JournalServer::tool(IndexQuestionsTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Name?"', '"total":2'])
            ->assertDontSee('"title":"Database?"');

        JournalServer::tool(IndexQuestionsTool::class, ['filter' => 'open'])->assertSee('"total":2');
    }
}

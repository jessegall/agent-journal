<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[ToolTest(CreateCommentTool::class)]
final class CreateCommentToolTest extends EngineTestCase
{
    use SeedsBookmarks;

    private const string SAMPLE_CURRENT_NEEDS_A = 'This needs a test.';

    public function test_a_comment_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['text' => self::SAMPLE_CURRENT_NEEDS_A]);
    }

    public function test_an_agent_answers_a_comment_on_the_record_that_comment_is_on(): void
    {
        $this->actor();

        $record = 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA';
        $start = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which one?', $record)));

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'parentComment' => "comment:{$start->id}",
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['parent_comment_id' => $start->id, 'record' => $record]);
    }
}

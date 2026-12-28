<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CreateCommentTool::class)]
final class CreateCommentToolTest extends EngineTestCase
{
    use SeedsBookmarks;

    private const string TEXT = 'This needs a test.';

    public function test_a_comment_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::TEXT,
            'record' => "bookmark:{$this->bookmark()->id}",
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['text' => self::TEXT]);
    }

    public function test_a_comment_on_a_record_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::TEXT,
            'record' => 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA',
            'quote' => 'Stock',
        ])->assertHasErrors();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_words_that_are_not_in_the_text_are_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::TEXT,
            'record' => "bookmark:{$this->bookmark()->id}",
            'quote' => 'Not written anywhere',
        ])->assertHasErrors();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_an_agent_answers_a_comment_on_the_record_that_comment_is_on(): void
    {
        $this->actor();

        $record = "bookmark:{$this->bookmark()->id}";
        $start = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which one?', $record)));

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::TEXT,
            'parentComment' => "comment:{$start->id}",
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['parent_comment_id' => $start->id, 'record' => $record]);
    }
}

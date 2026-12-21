<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateCommentTool::class)]
final class CreateCommentToolTest extends EngineTestCase
{
    private const string SAMPLE_CURRENT_NEEDS_A = 'This needs a test.';

    public function test_a_comment_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['text' => self::SAMPLE_CURRENT_NEEDS_A]);
    }

    public function test_an_agent_answers_a_comment_on_the_record_that_comment_is_on(): void
    {
        $this->actor();

        $record = 'task:01JAAAAAAAAAAAAAAAAAAAAAAA';
        $start = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which one?', $record)));

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'parentComment' => "comment:{$start->id}",
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['parent_comment_id' => $start->id, 'record' => $record]);
    }

    public function test_words_that_stand_in_the_document_twice_are_refused_until_enough_of_them_are_quoted(): void
    {
        $this->actor();

        $body = "Copy the **database** first.\n\nThen copy the photos.";
        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Moving', abstract: 'Short.', body: $body)),
        );

        $values = ['text' => self::SAMPLE_CURRENT_NEEDS_A, 'record' => "document:{$document->id}"];

        JournalServer::tool(CreateCommentTool::class, [...$values, 'quote' => 'opy the'])->assertHasErrors([
            __('comments.refused.quoted_more_than_once', ['count' => 2]),
        ]);

        JournalServer::tool(CreateCommentTool::class, [...$values, 'quote' => 'Copy the **database**'])
            ->assertHasNoErrors();

        $this->assertDatabaseCount('comments', 1);
        $this->assertDatabaseHas('comments', ['quote' => 'Copy the database']);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Resources\CommentResource;

#[ToolTest(UpdateCommentTool::class)]
final class UpdateCommentToolTest extends EngineTestCase
{
    private const string SAMPLE_CURRENT_NEEDS_TWO = 'This needs two tests.';

    public function test_the_comment_changes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(UpdateCommentTool::class, [
            'comment' => $comment->id,
            'text' => self::SAMPLE_CURRENT_NEEDS_TWO,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'text' => self::SAMPLE_CURRENT_NEEDS_TWO,
        ]);
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: 'This needs a test.', record: 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}

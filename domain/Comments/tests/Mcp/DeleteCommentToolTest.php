<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Resources\CommentResource;

#[ToolTest(DeleteCommentTool::class)]
final class DeleteCommentToolTest extends EngineTestCase
{
    public function test_the_comment_goes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(DeleteCommentTool::class, ['comment' => $comment->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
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

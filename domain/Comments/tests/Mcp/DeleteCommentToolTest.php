<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\CommentsStore;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Resources\CommentResource;

#[Tests(DeleteCommentTool::class)]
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

        return $this->domain(CommentsStore::class)->create(CreateCommentData::from([
            'text' => 'This needs a test.',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}

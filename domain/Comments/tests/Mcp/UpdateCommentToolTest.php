<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Resources\CommentResource;

#[Tests(UpdateCommentTool::class)]
final class UpdateCommentToolTest extends EngineTestCase
{
    public function test_the_comment_changes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(UpdateCommentTool::class, ['comment' => $comment->id, 'text' => 'This needs two tests.'])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'text' => 'This needs two tests.']);
    }

    private function comment(): CommentResource
    {
        return $this->domain(CommentsDomain::class)->create($this->actor(), new CreateCommentData('This needs a test.', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}

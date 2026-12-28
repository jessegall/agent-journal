<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteCommentCommand::class)]
final class DeleteCommentTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_the_comment_goes(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $this->dispatch(new DeleteCommentCommand($comment->id));

        $this->assertDatabaseCount('comments', 0);
        $this->assertRaised(CommentDeleted::class);
    }
}

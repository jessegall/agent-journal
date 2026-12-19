<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Resources\CommentResource;

#[CommandTest(DeleteCommentCommand::class)]
final class DeleteCommentTest extends EngineTestCase
{
    public function test_the_comment_goes(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $this->dispatch(new DeleteCommentCommand($comment->id));

        $this->assertDatabaseCount('comments', 0);
        $this->assertRaised(CommentDeleted::class);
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

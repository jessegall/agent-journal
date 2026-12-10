<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Resources\CommentResource;

#[Tests(DeleteCommentCommand::class)]
final class DeleteCommentTest extends EngineTestCase
{
    public function test_the_comment_goes(): void
    {
        $comment = $this->comment();
        $this->recordEvents();

        $this->dispatch(new DeleteCommentCommand($this->actor()->getKey(), $comment->id));

        $this->assertDatabaseCount('comments', 0);
        $this->assertRaised(CommentDeleted::class);
    }

    private function comment(): CommentResource
    {
        return $this->domain(CommentsDomain::class)->create($this->actor(), new CreateCommentData('This needs a test.', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}

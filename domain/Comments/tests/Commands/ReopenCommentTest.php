<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\ReopenComment\ReopenCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentReopened;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(ReopenCommentCommand::class)]
final class ReopenCommentTest extends EngineTestCase
{
    use SeedsBookmarks;

    public function test_a_comment_that_was_dealt_with_is_open_again(): void
    {
        $this->actor();

        $data = CreateCommentData::new('This needs a test.', 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA');
        $comment = $this->dispatch(new CreateCommentCommand($data));

        $this->dispatch(new ResolveCommentCommand($comment->id));
        $this->recordEvents();

        $reopened = $this->dispatch(new ReopenCommentCommand($comment->id));

        $this->assertFalse($reopened->isResolved);
        $this->assertRaised(CommentReopened::class);
    }
}

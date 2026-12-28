<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentResolved;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(ResolveCommentCommand::class)]
final class ResolveCommentTest extends EngineTestCase
{
    use SeedsBookmarks;

    public function test_the_comment_is_kept_as_dealt_with(): void
    {
        $this->actor();

        $record = "bookmark:{$this->bookmark()->id}";
        $data = CreateCommentData::new('This needs a test.', $record, quote: 'a test');
        $comment = $this->dispatch(new CreateCommentCommand($data));

        $this->recordEvents();

        $resolved = $this->dispatch(new ResolveCommentCommand($comment->id));

        $this->assertTrue($resolved->isResolved);
        $this->assertSame('a test', $resolved->quote->get());
        $this->assertRaised(CommentResolved::class);
    }
}

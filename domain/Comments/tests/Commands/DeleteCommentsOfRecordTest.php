<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteCommentsOfRecord\DeleteCommentsOfRecordCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Models\Comment;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteCommentsOfRecordCommand::class)]
final class DeleteCommentsOfRecordTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_the_comments_on_the_record_and_their_replies_go_and_others_stay(): void
    {
        $first = $this->comment();
        $kept = $this->comment();
        $reply = CreateCommentData::new('Agreed.', $first->record);

        $this->dispatch(new CreateCommentCommand($reply, new Some($first->id)));
        $this->recordEvents();

        $this->dispatch(new DeleteCommentsOfRecordCommand($first->record));

        $this->assertSame([$kept->id], Comment::query()->textsOf('id'));
        $this->assertRaised(CommentDeleted::class);
    }
}

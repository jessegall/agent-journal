<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateCommentCommand::class)]
final class UpdateCommentTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsAccounts;
    use SeedsInbox;

    private const string NEW_TEXT = 'This needs two tests.';

    public function test_the_segments_given_change(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::new(self::NEW_TEXT)),
        );

        $this->assertSame(self::NEW_TEXT, $updated->text);
        $this->assertRaised(CommentUpdated::class);
    }

    public function test_moving_a_comment_moves_its_replies_with_it(): void
    {
        $comment = $this->comment();
        $reply = $this->reply($comment);
        $secondRecord = $this->bookmarkOf($this->actor());

        $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::new(record: $secondRecord)),
        );

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
            'record' => $secondRecord,
        ]);
    }

    public function test_a_comment_cannot_move_to_a_record_that_does_not_exist(): void
    {
        $comment = $this->comment();
        $gone = 'bookmark:01JBBBBBBBBBBBBBBBBBBBBBBB';
        $move = new UpdateCommentCommand($comment->id, UpdateCommentData::new(record: $gone));

        $this->assertThrows(fn () => $this->dispatch($move), CommentRefused::class);
        $this->assertDatabaseMissing('comments', ['record' => $gone]);
    }

    public function test_a_comment_cannot_move_to_a_chat_its_writer_may_not_open(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->comment();
        $stranger = $this->agentActor();
        $move = new UpdateCommentCommand($comment->id, UpdateCommentData::new(record: $chat->toText()));

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $this->dispatch($move)),
            CommentRefused::class,
        );
        $this->assertDatabaseMissing('comments', ['record' => $chat->toText()]);

        $this->dispatch($move);

        $this->assertDatabaseHas('comments', ['record' => $chat->toText()]);
    }

    public function test_a_reply_cannot_move_away_from_its_parent(): void
    {
        $reply = $this->reply($this->comment());
        $secondRecord = $this->bookmarkOf($this->actor());

        $move = new UpdateCommentCommand($reply->id, UpdateCommentData::new(record: $secondRecord));

        $this->assertThrows(fn () => $this->dispatch($move), CommentRefused::class);

        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
            'record' => $secondRecord,
        ]);
    }

    private function reply(CommentResource $parent): CommentResource|Comment
    {
        $data = CreateCommentData::new('Agreed.', $parent->record);

        return $this->dispatch(new CreateCommentCommand($data, new Some($parent->id)));
    }
}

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
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[CommandTest(UpdateCommentCommand::class)]
final class UpdateCommentTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    private const string SECOND_RECORD = 'bookmark:01JBBBBBBBBBBBBBBBBBBBBBBB';

    private const string SAMPLE_CURRENT_NEEDS_TWO = 'This needs two tests.';

    public function test_the_segments_given_change(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::new(self::SAMPLE_CURRENT_NEEDS_TWO)),
        );

        $this->assertSame(self::SAMPLE_CURRENT_NEEDS_TWO, $updated->text);
        $this->assertRaised(CommentUpdated::class);
    }

    public function test_moving_a_comment_moves_its_replies_with_it(): void
    {
        $comment = $this->comment();
        $reply = $this->reply($comment->id);

        $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::new(record: self::SECOND_RECORD)),
        );

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
            'record' => self::SECOND_RECORD,
        ]);
    }

    public function test_a_comment_cannot_move_to_a_chat_its_writer_may_not_open(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->comment();
        $move = new UpdateCommentCommand($comment->id, UpdateCommentData::new(record: $chat->toText()));

        $this->assertThrows(fn () => $this->dispatch($move), CommentRefused::class);
        $this->assertDatabaseMissing('comments', ['record' => $chat->toText()]);
    }

    public function test_a_reply_cannot_move_away_from_its_parent(): void
    {
        $reply = $this->reply($this->comment()->id);

        $move = new UpdateCommentCommand($reply->id, UpdateCommentData::new(record: self::SECOND_RECORD));

        $this->assertThrows(fn () => $this->dispatch($move), CommentRefused::class);

        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
            'record' => self::SECOND_RECORD,
        ]);
    }

    private function reply(string $parentId): CommentResource|Comment
    {
        $data = CreateCommentData::new('Agreed.', 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA');

        return $this->dispatch(new CreateCommentCommand($data, new Some($parentId)));
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: 'This needs a test.', record: 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\CommentsApi;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

#[CommandTest(UpdateCommentCommand::class)]
final class UpdateCommentTest extends EngineTestCase
{
    private const string SECOND_RECORD = 'task:01JBBBBBBBBBBBBBBBBBBBBBBB';

    private const string SAMPLE_CURRENT_NEEDS_TWO = 'This needs two tests.';

    public function test_the_segments_given_change(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::from(['text' => self::SAMPLE_CURRENT_NEEDS_TWO])),
        );

        $this->assertSame(self::SAMPLE_CURRENT_NEEDS_TWO, $updated->text);
        $this->assertRaised(CommentUpdated::class);
    }

    public function test_moving_a_comment_moves_its_replies_with_it(): void
    {
        $comment = $this->comment();
        $reply = $this->reply($comment->id);

        $this->dispatch(
            new UpdateCommentCommand($comment->id, UpdateCommentData::from(['record' => self::SECOND_RECORD])),
        );

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
            'record' => self::SECOND_RECORD,
        ]);
    }

    public function test_a_reply_cannot_move_away_from_its_parent(): void
    {
        $reply = $this->reply($this->comment()->id);

        $move = new UpdateCommentCommand($reply->id, UpdateCommentData::from(['record' => self::SECOND_RECORD]));

        $this->assertThrows(fn () => $this->dispatch($move), CommentRefused::class);

        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
            'record' => self::SECOND_RECORD,
        ]);
    }

    private function reply(string $parentId): CommentResource|Comment
    {
        $data = CreateCommentData::from([
            'text' => 'Agreed.',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]);

        return $this->dispatch(new CreateCommentCommand($data, new Some($parentId)));
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->domain(CommentsApi::class)->create(
            text: 'This needs a test.',
            record: 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        );
    }
}

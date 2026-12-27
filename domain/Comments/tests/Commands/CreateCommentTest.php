<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Comment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[CommandTest(CreateCommentCommand::class)]
final class CreateCommentTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    private const string SAMPLE_CURRENT_NEEDS_A = 'This needs a test.';

    public function test_a_comment_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );

        $second = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );

        $this->assertSame(self::SAMPLE_CURRENT_NEEDS_A, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(CommentCreated::class, fn (CommentCreated $event) => $event->number === $second->number);
    }

    public function test_a_comment_on_a_chat_the_writer_may_not_open_is_refused(): void
    {
        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);

        $this->actor();

        $comment = new CreateCommentCommand(CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, $chat->toText()));

        $this->assertThrows(fn () => $this->dispatch($comment), CommentRefused::class);
        $this->assertDatabaseMissing('comments', ['record' => $chat->toText()]);
    }

    public function test_a_comment_on_a_comment_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, 'comment:01JAAAAAAAAAAAAAAAAAAAAAAA'),
        )), ValidationException::class);
    }

    public function test_a_reply_on_another_record_than_its_parent_is_refused(): void
    {
        $this->actor();

        $parent = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );

        $stale = new CreateCommentCommand(
            CreateCommentData::new(self::SAMPLE_CURRENT_NEEDS_A, 'bookmark:01JBBBBBBBBBBBBBBBBBBBBBBB'),
            new Some($parent->id),
        );

        $this->assertThrows(fn () => $this->dispatch($stale), CommentRefused::class);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(
                new CreateCommentCommand(CreateCommentData::new('  ', 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA')),
            ),
            ValidationException::class,
        );

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_comment_on_a_message_and_its_replies_keep_the_message(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $inboxes->send($chat->id, 'Copy the files first.');
        $data = CreateCommentData::new('Which files?', "inbox:{$chat->id}");

        $start = $this->dispatch(new CreateCommentCommand($data->onMessage($message->id)));
        $reply = $this->dispatch(new CreateCommentCommand($data, new Some($start->id)));

        $this->assertSame($message->id, Comment::query()->findOrFail($start->id)->message_id->get());
        $this->assertSame($message->id, Comment::query()->findOrFail($reply->id)->message_id->get());
    }

    public function test_a_comment_on_a_message_is_refused_to_who_may_not_write_in_its_chat(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $inboxes->send($chat->id, 'Copy the files first.');

        $command = new CreateCommentCommand(
            CreateCommentData::new('Which files?', "inbox:{$chat->id}")->onMessage($message->id),
        );

        $this->assertThrows(
            fn () => $this->asActor($this->newActor(), fn () => $this->dispatch($command)),
            CommentRefused::class,
        );

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_comment_on_a_message_of_another_chat_or_of_no_chat_is_refused(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$user]);
        $message = $inboxes->send($this->openInbox('Work', [$user])->id, 'Copy the files first.');

        foreach (["inbox:{$chat->id}", 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'] as $record) {
            $data = CreateCommentData::new('Which files?', $record)->onMessage($message->id);

            $this->assertThrows(fn () => $this->dispatch(new CreateCommentCommand($data)), CommentRefused::class);
        }

        $this->assertDatabaseCount('comments', 0);
    }
}

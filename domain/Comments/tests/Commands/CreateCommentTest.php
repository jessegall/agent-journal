<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CreateCommentCommand::class)]
final class CreateCommentTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBookmarks;
    use SeedsInbox;

    private const string TEXT = 'This needs a test.';

    public function test_a_comment_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();
        $record = $this->bookmarkRecord();

        $first = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::TEXT, $record),
            ),
        );

        $second = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::TEXT, $record),
            ),
        );

        $this->assertSame(self::TEXT, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(CommentCreated::class, fn (CommentCreated $event) => $event->number === $second->number);
    }

    public function test_a_comment_on_a_record_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        $comment = new CreateCommentCommand(CreateCommentData::new(self::TEXT, 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'));

        $this->assertThrows(fn () => $this->dispatch($comment), CommentRefused::class);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_comment_on_a_chat_the_writer_may_not_open_is_refused(): void
    {
        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);

        $this->actor();

        $comment = new CreateCommentCommand(CreateCommentData::new(self::TEXT, $chat->toText()));
        $stranger = $this->agentActor();

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $this->dispatch($comment)),
            CommentRefused::class,
        );
        $this->assertDatabaseMissing('comments', ['record' => $chat->toText()]);

        $this->dispatch($comment);

        $this->assertDatabaseHas('comments', ['record' => $chat->toText()]);
    }

    public function test_a_comment_on_a_comment_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new(self::TEXT, 'comment:01JAAAAAAAAAAAAAAAAAAAAAAA'),
        )), ValidationException::class);
    }

    public function test_a_reply_on_another_record_than_its_parent_is_refused(): void
    {
        $this->actor();

        $parent = $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(self::TEXT, $this->bookmarkRecord()),
            ),
        );

        $stale = new CreateCommentCommand(
            CreateCommentData::new(self::TEXT, $this->bookmarkRecord()),
            new Some($parent->id),
        );

        $this->assertThrows(fn () => $this->dispatch($stale), CommentRefused::class);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_a_reply_to_a_reply_stands_directly_below_the_comment_that_starts_the_talk(): void
    {
        $this->actor();

        $data = CreateCommentData::new(self::TEXT, $this->bookmarkRecord());
        $start = $this->dispatch(new CreateCommentCommand($data));
        $reply = $this->dispatch(new CreateCommentCommand($data, new Some($start->id)));
        $second = $this->dispatch(new CreateCommentCommand($data, new Some($reply->id)));

        $this->assertSame($start->id, Comment::query()->findOrFail($second->id)->parent_comment_id->get());
    }

    public function test_a_reply_of_a_user_opens_a_resolved_talk_again_and_one_of_an_agent_does_not(): void
    {
        $user = $this->actor();
        $data = CreateCommentData::new(self::TEXT, $this->bookmarkRecord());
        $start = $this->dispatch(new CreateCommentCommand($data));
        $reply = new CreateCommentCommand($data, new Some($start->id));

        $this->dispatch(new ResolveCommentCommand($start->id));
        $this->asActor($this->agentActor(), fn () => $this->dispatch($reply));

        $this->assertTrue(Comment::query()->findOrFail($start->id)->is_resolved);

        $this->asActor($user, fn () => $this->dispatch($reply));

        $this->assertFalse(Comment::query()->findOrFail($start->id)->is_resolved);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(
                new CreateCommentCommand(CreateCommentData::new('  ', $this->bookmarkRecord())),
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

        foreach (["inbox:{$chat->id}", $this->bookmarkRecord()] as $record) {
            $data = CreateCommentData::new('Which files?', $record)->onMessage($message->id);

            $this->assertThrows(fn () => $this->dispatch(new CreateCommentCommand($data)), CommentRefused::class);
        }

        $this->assertDatabaseCount('comments', 0);
    }

    /**
     * A new bookmark, as its reference.
     */
    private function bookmarkRecord(): string
    {
        return "bookmark:{$this->bookmark()->id}";
    }
}

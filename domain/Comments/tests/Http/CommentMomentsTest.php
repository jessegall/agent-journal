<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CommentMomentData;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Http\CommentMoments;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommentMoments::class)]
final class CommentMomentsTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    public function test_an_answer_of_an_agent_shows_in_its_chat_with_the_comment_and_the_record(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($user);
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $asked = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which words?', $record)));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);

        $this->workInRun($agent, $chat->id);

        $answer = $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('All of them.', $record), new Some($asked->id)),
        ));

        $reference = RecordReference::to(Comment::class, $asked->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertSame(
            $reference->toText(),
            ChatMark::query()->inInbox($chat->id)->sole()->record()->get()->toText(),
        );

        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertTrue($moment->isUserComment);
        $this->assertSame('Which words?', $moment->comment->text);
        $this->assertSame([$answer->id], array_column($moment->replies, 'key'));
        $this->assertStringContainsString('Stock list', $moment->title);
        $this->assertSame($record, $moment->about);
    }

    public function test_a_comment_that_answers_none_stays_out_of_the_chat(): void
    {
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);
        $chat = $this->openInbox('Talk', [$agent]);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('A remark.', $record)),
        ));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);
    }

    public function test_an_agent_reply_updates_the_users_comment_and_stands_as_one_talk_where_it_answers(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $other = $this->newActor();
        $chat = $this->openInbox('Talk', [$user, $agent]);
        $work = $this->openInbox('Work', [$agent]);
        $record = $this->bookmarkOf($agent);
        $comment = $this->commentOf($user, $record, 'Which words?');
        $replyTo = new Some($comment->id);
        $aside = new CreateCommentCommand(CreateCommentData::new('I wonder too.', $record), $replyTo);

        $this->asActor($other, fn () => $this->dispatch($aside));

        $page = $this->get(route('chats.show', $chat->id));

        Event::fake([RecordsChanged::class]);

        $this->workInRun($agent, $work->id);

        $reply = new CreateCommentCommand(CreateCommentData::new('All of them.', $record), $replyTo);
        $answer = $this->asActor($agent, fn () => $this->dispatch($reply));

        $this->assertSame("comment:{$comment->id}", ChatMark::query()->inInbox($work->id)->sole()->subject->get());

        $signal = "CommentEvent@comment:{$comment->id}";

        $this->assertContains(
            '.'.$signal,
            $page->viewData('page')['liveProps']['newestEntries']['listeners'][0]['events'],
        );

        Event::assertDispatched(RecordsChanged::class, fn (RecordsChanged $change): bool => $change->group === $signal
            && in_array($user->actorId(), $change->userIds, true));

        $page->assertInertia(fn (AssertableInertia $props) => $props
            ->has('entries.items', 1)
            ->where('entries.items.0.moment.comment.text', 'Which words?')
            ->has('entries.items.0.moment.replies', 1)
            ->reloadOnly('newestEntries', fn (AssertableInertia $reload) => $reload
                ->has('newestEntries.items', 1)
                ->where('newestEntries.items.0.moment.comment.key', $comment->id)
                ->where('newestEntries.items.0.moment.replies.1.key', $answer->id)
                ->where('newestEntries.items.0.moment.replies.1.authorName', $agent->name())
                ->where('newestEntries.items.0.moment.replies.1.text', 'All of them.')));
    }

    public function test_a_comment_that_was_dealt_with_without_words_says_so(): void
    {
        $record = $this->bookmarkOf($this->actor());
        $asked = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Close this one.', $record)));

        $this->dispatch(new UpdateCommentCommand($asked->id, UpdateCommentData::new(isResolved: true)));

        $reference = RecordReference::to(Comment::class, $asked->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertTrue($moment->comment->isResolved);
        $this->assertSame([], $moment->replies);
    }

    public function test_a_talk_shows_every_reply_oldest_first_with_its_markdown_drawn(): void
    {
        $user = $this->actor();
        $record = $this->bookmarkOf($user);
        $asked = $this->commentOf($user, $record, 'Which words?');
        $first = $this->replyTo($asked->id, $record, 'The **ready work**.');
        $second = $this->replyTo($first->id, $record, 'And `the rest`.');
        $reference = RecordReference::to(Comment::class, $second->id);

        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertSame($asked->id, $moment->comment->key);
        $this->assertSame([$first->id, $second->id], array_column($moment->replies, 'key'));
        $this->assertStringContainsString('<strong>ready work</strong>', $moment->replies[0]->html);
        $this->assertStringContainsString('<code>the rest</code>', $moment->replies[1]->html);
        $this->assertTrue($moment->comment->replyHref->isDefined());
    }

    public function test_who_may_not_write_in_the_chat_of_a_message_gets_no_way_to_reply(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Talk', [$user]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'Copy the files first.');
        $comment = $this->commentOnMessage($user, $chat->id, $message->id);
        $reference = RecordReference::to(Comment::class, $comment->id);
        $moments = $this->domain(RecordMomentRegistry::class);

        $this->assertTrue($moments->momentsOf([$reference])[$reference->toText()]->comment->replyHref->isDefined());

        $this->actingOwner();

        $moment = $moments->momentsOf([$reference])[$reference->toText()];

        $this->assertTrue($moment->comment->replyHref->isEmpty());
    }

    /**
     * What the signed-in actor answers to the comment.
     */
    private function replyTo(string $commentId, string $record, string $text): CommentResource
    {
        $data = CreateCommentData::new($text, $record);

        return $this->dispatch(new CreateCommentCommand($data, new Some($commentId)));
    }

    public function test_a_comment_on_a_message_leads_to_the_message(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$user]);
        $message = $inboxes->send($chat->id, 'Copy the files first.');
        $comment = $this->commentOnMessage($user, $chat->id, $message->id);
        $reference = RecordReference::to(Comment::class, $comment->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommentMomentData::class, $moment);

        $this->assertSame(
            route('chats.messages.show', [
                'inbox' => $chat->id,
                'message' => $message->id,
            ]),
            $moment->href,
        );
    }
}

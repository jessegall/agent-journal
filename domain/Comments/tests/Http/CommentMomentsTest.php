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
use Domain\Comments\Tests\Support\CommentsOnTask;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CommentMoments::class)]
final class CommentMomentsTest extends EngineTestCase
{
    use CommentsOnTask;

    public function test_an_answer_of_an_agent_shows_in_its_chat_with_the_comment_and_the_record(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->taskOf($user);
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);
        $asked = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Which words?', $record)));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);

        $this->workInRun($agent, $chat->id);

        $answer = $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('All of them.', $record), new Some($asked->id)),
        ));

        $reference = RecordReference::to(Comment::class, $answer->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertSame(
            $reference->toText(),
            ChatMark::query()->inInbox($chat->id)->sole()->record()->get()->toText(),
        );

        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertFalse($moment->isUserComment);
        $this->assertSame('Which words?', $moment->comment->text);
        $this->assertSame('All of them.', $moment->answer->get()->text);
        $this->assertStringContainsString('Write the guide', $moment->title);
        $this->assertSame($record, $moment->about);
    }

    public function test_a_comment_that_answers_none_stays_out_of_the_chat(): void
    {
        $agent = $this->agentActor();
        $record = $this->taskOf($agent);
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$agent]);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, fn (): CommentResource => $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new('A remark.', $record)),
        ));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id]);
    }

    public function test_an_agent_reply_updates_the_users_comment_and_stands_in_its_own_bubble(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$user, $agent]);
        $work = $inboxes->create(label: 'Work', members: [$agent]);
        $record = $this->taskOf($agent);
        $comment = $this->commentOf($user, $record, 'Which words?');
        $replyTo = new Some($comment->id);
        $aside = new CreateCommentCommand(CreateCommentData::new('I wonder too.', $record), $replyTo);

        $this->asActor($other, fn () => $this->dispatch($aside));

        $page = $this->get(route('chats.show', $chat->id));

        Event::fake([RecordsChanged::class]);

        $this->workInRun($agent, $work->id);

        $reply = new CreateCommentCommand(CreateCommentData::new('All of them.', $record), $replyTo);
        $answer = $this->asActor($agent, fn () => $this->dispatch($reply));

        $this->assertSame("comment:{$answer->id}", ChatMark::query()->inInbox($work->id)->sole()->subject->get());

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
            ->where('entries.items.0.moment.answer', null)
            ->reloadOnly('newestEntries', fn (AssertableInertia $reload) => $reload
                ->has('newestEntries.items', 1)
                ->where('newestEntries.items.0.moment.comment.id', $comment->id)
                ->where('newestEntries.items.0.moment.answer.id', $answer->id)
                ->where('newestEntries.items.0.moment.answer.writerName', $agent->name())
                ->where('newestEntries.items.0.moment.answer.text', 'All of them.')));
    }

    public function test_a_comment_that_was_dealt_with_without_words_says_so(): void
    {
        $record = $this->taskOf($this->actor());
        $asked = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Close this one.', $record)));

        $this->dispatch(new UpdateCommentCommand($asked->id, UpdateCommentData::new(isResolved: true)));

        $reference = RecordReference::to(Comment::class, $asked->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommentMomentData::class, $moment);
        $this->assertTrue($moment->isResolved);
        $this->assertTrue($moment->answer->isEmpty());
    }

    public function test_a_comment_on_a_message_leads_to_the_message(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$user]);
        $message = $inboxes->send($chat->id, 'Copy the files first.');
        $comment = $this->commentOnMessage($user, $chat->id, $message->id);
        $reference = RecordReference::to(Comment::class, $comment->id);
        $moment = $this->domain(RecordMomentRegistry::class)->momentsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(CommentMomentData::class, $moment);

        $this->assertSame(
            route('chats.show', [
                'inbox' => $chat->id,
                'message' => $message->id,
            ]),
            $moment->href,
        );
    }
}

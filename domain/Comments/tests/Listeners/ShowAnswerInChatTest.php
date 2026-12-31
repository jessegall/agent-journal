<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Listeners;

use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Listeners\ShowAnswerInChat;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAnswerInChat::class)]
final class ShowAnswerInChatTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    public function test_an_answer_shows_its_talk_in_a_chat_without_it_and_a_first_comment_does_not(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);
        $comment = $this->commentOf($user, $record);

        // The chat is opened after the comment, so it does not show that.
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;

        $first = $this->asActor($agent, function () use ($agent, $chatId, $record, $comment): CommentResource {
            $this->workInRun($agent, $chatId);

            $data = CreateCommentData::new('Done.', $record);
            $first = $this->dispatch(new CreateCommentCommand($data));

            $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));
            $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));

            return $first;
        });

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'subject' => "comment:{$comment->id}",
        ]);

        $this->assertDatabaseCount('chat_marks', 1);

        $this->assertDatabaseMissing('chat_marks', ['subject' => "comment:{$first->id}"]);
    }

    public function test_an_answer_joins_the_card_of_its_comment_in_the_same_chat(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $record = $this->bookmarkOf($agent);

        $this->dispatch(new CreateLinkCommand($record, "inbox:{$chatId}"));

        $comment = $this->commentOf($user, $record);

        $answer = $this->asActor($agent, function () use ($agent, $chatId, $record, $comment): CommentResource {
            $this->workInRun($agent, $chatId);

            $data = CreateCommentData::new('Done.', $record);

            return $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));
        });

        $page = $this->get(route('chats.show', $chatId));

        $page->assertInertia(fn (AssertableInertia $props) => $props
            ->has('entries.items', 1)
            ->where('entries.items.0.moment.comment.key', $comment->id)
            ->where('entries.items.0.moment.replies.0.key', $answer->id));

        // An open page reads the card again once the comment is answered.
        $this->assertStringContainsString(
            '.CommentEvent',
            json_encode($page->viewData('page')['liveProps']['newestEntries']),
        );
    }
}

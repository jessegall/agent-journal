<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Http;

use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Http\MessageCommentExtension;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageCommentExtension::class)]
final class MessageCommentExtensionTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsInbox;

    public function test_a_chat_offers_comment_on_words_and_shows_the_open_comments_on_its_messages(): void
    {
        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$user]);
        $message = $inboxes->send($chat->id, 'Copy the files first.');
        $comment = $this->commentOnMessage($user, $chat->id, $message->id);
        $solved = $this->commentOnMessage($user, $chat->id, $message->id);

        $this->commentOf($user, "inbox:{$chat->id}");

        $this->dispatch(new ResolveCommentCommand($solved->id));

        $page = $this->get(route('chats.show', $chat->id));

        $extensions = $page->viewData('page')['liveProps']['messageExtensions'];

        $this->assertContains(".CommentEvent@inbox:{$chat->id}", $extensions['listeners'][0]['events']);

        $page->assertInertia(static fn (AssertableInertia $props) => $props
            ->where('wordsOffers.0.component.path', 'components/chat/CommentOffer')
            ->has('messageExtensions', 1)
            ->where('messageExtensions.0.component.owner', 'Comments')
            ->where('messageExtensions.0.component.path', 'components/chat/MessageComments')
            ->has('messageExtensions.0.comments.comments', 1)
            ->where('messageExtensions.0.comments.comments.0.key', $comment->id)
            ->where('messageExtensions.0.comments.comments.0.messageId', $message->id)
            ->etc());
    }
}

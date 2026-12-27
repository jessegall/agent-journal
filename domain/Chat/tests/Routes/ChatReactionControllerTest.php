<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\ChatReactionController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatReactionController::class)]
final class ChatReactionControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_reaction_shows_under_its_message_and_taking_it_back_removes_it(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$actor]);
        $message = $inboxes->send($chat->id, 'Hello');
        $address = "/chats/{$chat->id}/messages/{$message->id}/reactions";
        $reaction = ['reaction' => Reaction::Party->value];

        $this->from("/chats/{$chat->id}")->post($address, $reaction)->assertRedirect("/chats/{$chat->id}");

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.reactions.0.reaction', Reaction::Party->value)
            ->where('entries.items.0.reactions.0.count', 1)
            ->where('entries.items.0.reactions.0.isViewers', true));

        $this->from("/chats/{$chat->id}")->delete($address, $reaction);

        $this->get("/chats/{$chat->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items.0.reactions', 0),
        );
    }
}

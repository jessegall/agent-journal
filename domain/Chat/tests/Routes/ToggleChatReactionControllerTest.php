<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Http\Controllers\ToggleChatReactionController;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[Tests(ToggleChatReactionController::class)]
final class ToggleChatReactionControllerTest extends EngineTestCase
{
    public function test_a_reaction_shows_under_its_message_and_a_second_click_takes_it_back(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $message = $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Hello']));
        $address = "/chats/{$chat->id}/messages/{$message->id}/reactions";
        $reaction = ['reaction' => Reaction::Party->value];

        $this->from("/chats/{$chat->id}")->post($address, $reaction)
            ->assertRedirectContains(ChatEntryListData::PAGE_NAME.'=');

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.reactions.0.reaction', Reaction::Party->value)
            ->where('entries.items.0.reactions.0.count', 1)
            ->where('entries.items.0.reactions.0.isViewers', true));

        $this->from("/chats/{$chat->id}")->post($address, $reaction);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page->has('entries.items.0.reactions', 0));
    }
}

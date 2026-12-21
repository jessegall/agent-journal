<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\AddChatFavoriteController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AddChatFavoriteController::class)]
final class AddChatFavoriteControllerTest extends EngineTestCase
{
    public function test_the_viewer_makes_the_chat_one_of_its_favorites(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/favorite")->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseHas('chat_preferences', [
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->actorId(),
            'is_favorite' => true,
        ]);
    }

    public function test_a_page_that_is_already_left_gets_nothing_back(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->postJson("/chats/{$chat->id}/favorite")->assertNoContent();

        $this->assertDatabaseHas('chat_preferences', [
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->actorId(),
            'is_favorite' => true,
        ]);
    }
}

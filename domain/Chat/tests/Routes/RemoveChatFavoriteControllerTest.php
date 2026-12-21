<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Http\Controllers\RemoveChatFavoriteController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RemoveChatFavoriteController::class)]
final class RemoveChatFavoriteControllerTest extends EngineTestCase
{
    public function test_the_viewer_takes_the_chat_off_its_favorites(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/unfavorite")->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }

    public function test_a_page_that_is_already_left_gets_nothing_back(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->postJson("/chats/{$chat->id}/unfavorite")->assertNoContent();

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\RemoveChatFavoriteController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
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

        $inboxes->addFavorite($chat->id);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/unfavorite")->assertRedirect("/chats/{$chat->id}");

        $this->assertFalse(
            $inboxes->findMany(InboxFilters::all()->withFavorite($viewer)->only($chat->id))->sole()->isFavorite(),
        );
    }

    public function test_a_page_that_is_already_left_gets_nothing_back(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $inboxes->addFavorite($chat->id);

        $this->postJson("/chats/{$chat->id}/unfavorite")->assertNoContent();

        $this->assertFalse(
            $inboxes->findMany(InboxFilters::all()->withFavorite($viewer)->only($chat->id))->sole()->isFavorite(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenChatController::class)]
final class OpenChatControllerTest extends EngineTestCase
{
    public function test_opening_a_chat_shows_its_closed_tab_again(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $inboxes->hide($chat->id);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/open")->assertRedirect("/chats/{$chat->id}");

        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($viewer)->only($chat->id))->isNotEmpty());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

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

        $this->assertTrue($inboxes->exists($chat->id, InboxFilters::shownTo($viewer)));
    }
}

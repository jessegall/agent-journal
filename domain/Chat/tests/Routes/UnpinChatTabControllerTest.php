<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\UnpinChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Tests(UnpinChatTabController::class)]
final class UnpinChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_takes_its_tab_of_the_chat_off_its_pinned_tabs(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $inboxes->pin($chat->id);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/unpin")->assertRedirect("/chats/{$chat->id}");

        $this->assertFalse($inboxes->findOrFail($chat->id, InboxFilters::all()->withPinned($viewer))->isPinned());
    }
}

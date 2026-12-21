<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Http\Controllers\UnpinChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UnpinChatTabController::class)]
final class UnpinChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_takes_its_tab_of_the_chat_off_its_pinned_tabs(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->dispatch(new PinChatCommand($chat->id));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/unpin")->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }
}

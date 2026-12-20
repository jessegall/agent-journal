<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\PinChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Tests(PinChatTabController::class)]
final class PinChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_pins_its_tab_of_the_chat(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/pin")->assertRedirect("/chats/{$chat->id}");

        $this->assertTrue($inboxes->findOrFail($chat->id, InboxFilters::all()->withPinned($viewer))->isPinned());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\PinChatTabController;
use Domain\Chat\Models\ChatPreference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PinChatTabController::class)]
final class PinChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_pins_its_tab_of_the_chat(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/pin")->assertRedirect("/chats/{$chat->id}");

        $preference = ChatPreference::query()->forActor($viewer)->inChat($chat->id)->sole();

        $this->assertTrue($preference->isPinned());
    }
}

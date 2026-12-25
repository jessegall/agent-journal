<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CloseChatTabController::class)]
final class CloseChatTabControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_viewer_hides_the_chat_from_its_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/close")->assertRedirect("/chats/{$chat->id}");

        $this->assertFalse(
            $this->domain(InboxesApi::class)->findMany(InboxFilters::shownTo($viewer)->only($chat->id))->isNotEmpty(),
        );
    }
}

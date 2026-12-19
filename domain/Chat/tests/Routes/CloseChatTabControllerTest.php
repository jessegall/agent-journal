<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Tests(CloseChatTabController::class)]
final class CloseChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_hides_the_chat_from_its_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/close")->assertRedirect("/chats/{$chat->id}");

        $this->assertFalse($this->domain(InboxesApi::class)->exists($chat->id, InboxFilters::shownTo($viewer)));
    }
}

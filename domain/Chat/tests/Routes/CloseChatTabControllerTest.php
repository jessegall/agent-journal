<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(CloseChatTabController::class)]
final class CloseChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_hides_the_chat_from_its_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$viewer]);
        $open = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Open']), [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/close")->assertRedirect("/chats/{$chat->id}");

        $tabs = $this->domain(InboxesApi::class)->lastOpenedWithUnreadCounts($viewer, $open->id, 10)->pluck('id')->all();

        $this->assertSame([$open->id], $tabs);
    }
}

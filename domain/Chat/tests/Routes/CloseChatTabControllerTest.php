<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(CloseChatTabController::class)]
final class CloseChatTabControllerTest extends EngineTestCase
{
    public function test_the_viewer_hides_the_chat_from_its_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$viewer]);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/close")->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->getKey(),
            'is_hidden' => true,
        ]);
    }
}

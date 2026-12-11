<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesStore;

#[Tests(ReadChatController::class)]
final class ReadChatControllerTest extends EngineTestCase
{
    public function test_the_viewer_reads_every_message_another_actor_wrote_in_the_chat(): void
    {
        $other = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create($other, new CreateInboxData('Talk'), [$other, $viewer]);
        $inboxes->createMessage($other, $chat->id, new CreateMessageData('First'));
        $inboxes->createMessage($other, $chat->id, new CreateMessageData('Second'));
        $inboxes->createMessage($viewer, $chat->id, new CreateMessageData('Mine'));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/read")->assertRedirect("/chats/{$chat->id}");

        $this->assertSame([], $inboxes->unreadMessageIdsOf($chat->id, $viewer));
        $this->assertDatabaseCount('message_readers', 2);
    }
}

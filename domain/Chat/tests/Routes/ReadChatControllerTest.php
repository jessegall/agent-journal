<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\InboxesStore;

#[Tests(ReadChatController::class)]
final class ReadChatControllerTest extends EngineTestCase
{
    public function test_the_viewer_reads_every_message_another_actor_wrote_in_the_chat(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$different, $viewer]);
        $this->asActor($different, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'First'])));
        $this->asActor($different, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Second'])));
        $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Mine']));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/read")->assertRedirect("/chats/{$chat->id}");

        $this->assertSame([], $inboxes->unreadMessageIdsOf($chat->id, $viewer));
        $this->assertDatabaseCount('message_readers', 2);
    }

    public function test_reading_a_chat_opens_its_closed_tab_again(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$viewer]);
        $this->domain(InboxesStore::class)->updateMember($chat->id, UpdateInboxMemberData::from(['isHidden' => true]));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/read");

        $this->assertDatabaseHas('inbox_members', ['actor_id' => $viewer->getKey(), 'is_hidden' => false]);
    }
}

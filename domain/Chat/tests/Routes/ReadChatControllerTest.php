<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(ReadChatController::class)]
final class ReadChatControllerTest extends EngineTestCase
{
    public function test_the_viewer_reads_every_message_it_was_shown_that_another_actor_wrote(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$different, $viewer]);

        $first = $this->asActor($different, fn () => $inboxes->createMessage($chat->id, body: 'First'));
        $second = $this->asActor($different, fn () => $inboxes->createMessage($chat->id, body: 'Second'));
        $viewersMessage = $inboxes->createMessage($chat->id, body: 'Mine');

        $shown = [
            'messages' => [
                $first->id,
                $second->id,
                $viewersMessage->id,
            ],
        ];

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/read", $shown)
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertSame([], $inboxes->unreadMessageIdsOf($chat->id, $viewer));
    }

    public function test_naming_messages_reads_only_those(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$different, $viewer]);

        $first = $this->asActor($different, fn () => $inboxes->createMessage($chat->id, body: 'First'));
        $second = $this->asActor($different, fn () => $inboxes->createMessage($chat->id, body: 'Second'));

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/read", ['messages' => [$first->id]]);

        $this->assertSame([$second->id], $inboxes->unreadMessageIdsOf($chat->id, $viewer));
    }

    public function test_reading_a_chat_opens_its_closed_tab_again(): void
    {
        $viewer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$viewer]);
        $open = $this->domain(InboxesApi::class)->create(label: 'Open', members: [$viewer]);

        $this->domain(InboxesApi::class)->updateMember($chat->id, isHidden: true);

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/read");

        $tabs = $this->domain(InboxesApi::class)
            ->lastOpenedWithUnreadCounts($viewer, $open->id, 10)
            ->pluck('id')
            ->all();

        $this->assertContains($chat->id, $tabs);
    }
}

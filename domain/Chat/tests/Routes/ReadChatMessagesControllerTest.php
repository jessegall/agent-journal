<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\ReadChatMessagesController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadChatMessagesController::class)]
final class ReadChatMessagesControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_only_the_messages_that_were_on_the_screen_are_read(): void
    {
        $writer = $this->newActor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer, $writer]);
        $seen = $this->asActor($writer, fn () => $inboxes->send($chat->id, 'Seen'));
        $below = $this->asActor($writer, fn () => $inboxes->send($chat->id, 'Below'));

        $this->postJson("/chats/{$chat->id}/read", ['messages' => [$seen->id]])->assertNoContent();

        $unread = $inboxes->findMessages(MessageFilters::inInbox($chat->id)->unreadBy($viewer), new MessageHeaders());

        $this->assertSame([$below->id], $unread->keys()->all());
    }

    public function test_a_message_of_another_chat_stays_unread(): void
    {
        $writer = $this->newActor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer, $writer]);
        $other = $this->openInbox('Other', [$viewer, $writer]);
        $message = $this->asActor($writer, fn () => $inboxes->send($other->id, 'Hello'));

        $this->postJson("/chats/{$chat->id}/read", ['messages' => [$message->id]])->assertNoContent();

        $filters = MessageFilters::inInbox($other->id)->unreadBy($viewer);
        $this->assertCount(1, $inboxes->findMessages($filters, new MessageHeaders()));
    }

    public function test_a_26_character_message_id_that_is_not_a_ulid_is_refused(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);
        $messageId = str_repeat('x', 26);

        $this->withExceptionHandling()
            ->postJson("/chats/{$chat->id}/read", ['messages' => [$messageId]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('messages.0');
    }
}

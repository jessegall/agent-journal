<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\OwnMessageController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(OwnMessageController::class)]
final class OwnMessageControllerTest extends EngineTestCase
{
    public function test_a_user_changes_and_deletes_a_message_of_its_own(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$this->actor()]);
        $kept = $inboxes->send($chat->id, 'Helo');
        $gone = $inboxes->send($chat->id, 'Never mind');

        $this->patch("/chats/{$chat->id}/messages/{$kept->id}", ['body' => 'Hello'])->assertRedirect();
        $this->post("/chats/{$chat->id}/messages/{$gone->id}/delete")->assertRedirect();

        $this->assertSame(['Hello'], $this->bodiesIn($chat->id));
    }

    public function test_a_message_of_somebody_else_is_left_alone(): void
    {
        $this->withExceptionHandling();

        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$this->actor(), $other]);
        $theirs = $this->asActor($other, static fn () => $inboxes->send($chat->id, 'Mine'));

        $this->patch("/chats/{$chat->id}/messages/{$theirs->id}", ['body' => 'Yours'])->assertForbidden();
        $this->post("/chats/{$chat->id}/messages/{$theirs->id}/delete")->assertForbidden();

        $this->assertSame(['Mine'], $this->bodiesIn($chat->id));
    }

    /**
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->first(10))
            ->map(static fn (MessageContract $message): string => $message->body)
            ->values()
            ->all();
    }
}

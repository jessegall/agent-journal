<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\OwnMessageController;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(OwnMessageController::class)]
final class OwnMessageControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_user_changes_and_deletes_a_message_of_its_own(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $kept = $inboxes->send($chat->id, 'Helo');
        $gone = $inboxes->send($chat->id, 'Never mind');

        $this->patch("/chats/{$chat->id}/messages/{$kept->id}", ['body' => 'Hello'])->assertRedirect();
        $this->post("/chats/{$chat->id}/messages/{$gone->id}/delete")->assertRedirect();

        $this->assertSame(['Hello'], $this->bodiesIn($chat->id));
    }

    public function test_a_changed_message_waits_again_for_who_read_it_and_wakes_its_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);
        $sent = $inboxes->send($chat->id, 'Helo');
        $waiting = MessageFilters::inInbox($chat->id)->waitingFor($agent);

        $this->asActor($agent, static fn () => $inboxes->read([$chat->id], [$sent->id => $sent->version]));
        $this->assertCount(0, $inboxes->findMessages($waiting, new MessageHeaders()));

        $this->patch("/chats/{$chat->id}/messages/{$sent->id}", ['body' => 'Hello'])->assertRedirect();

        $this->assertCount(1, $inboxes->findMessages($waiting, new MessageHeaders()));
        Queue::assertPushed(ReplyToMessage::class, 2);

        $text = $this->app->make(MessageTextWriter::class)->textsOf($chat->id, [$sent->id], $agent)->text;

        $this->assertStringContainsString(__('agents.messages.text.changed'), $text);
        $this->assertTrue($this->get("/chats/{$chat->id}")->inertiaProps('entries')['items'][0]['isEdited']);
    }

    public function test_a_message_of_somebody_else_is_left_alone(): void
    {
        $this->withExceptionHandling();

        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor(), $other]);
        $theirs = $this->asActor($other, static fn () => $inboxes->send($chat->id, 'Mine'));

        $this->patch("/chats/{$chat->id}/messages/{$theirs->id}", ['body' => 'Yours'])->assertForbidden();
        $this->post("/chats/{$chat->id}/messages/{$theirs->id}/delete")->assertForbidden();

        $this->assertSame(['Mine'], $this->bodiesIn($chat->id));
    }

    /**
     * @param  string  $inboxId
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

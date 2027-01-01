<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\Http\Controllers\OpenChatMessageController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Support\Header;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(OpenChatMessageController::class)]
final class OpenChatMessageControllerTest extends EngineTestCase
{
    use SeedsInbox;
    use SwitchesPages;

    public function test_a_message_link_opens_its_chat_at_that_message(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'A message to find.');
        $address = route('chats.messages.show', ['inbox' => $chat->id, 'message' => $message->id]);

        $chatAddress = route('chats.show', $chat->id);

        $this->get($address)->assertRedirect("{$chatAddress}#message-{$message->id}");
    }

    public function test_a_message_link_to_a_missing_chat_is_not_found(): void
    {
        $viewer = $this->actor();
        $address = route('chats.messages.show', ['inbox' => $viewer->actorId(), 'message' => $viewer->actorId()]);

        $this->withExceptionHandling()->get($address)->assertNotFound();
    }

    public function test_an_inertia_visit_keeps_the_scroll_anchor(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'A message to find.');
        $address = route('chats.messages.show', ['inbox' => $chat->id, 'message' => $message->id]);
        $chatAddress = route('chats.show', $chat->id);

        $this->visitFrom($this->openWhole($chatAddress), $address)
            ->assertStatus(409)
            ->assertHeader(Header::LOCATION, "{$chatAddress}#message-{$message->id}");
    }
}

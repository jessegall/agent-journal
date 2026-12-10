<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatShowPage::class)]
final class ChatShowPageTest extends EngineTestCase
{
    public function test_messages_and_marks_show_in_the_order_they_happened(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesDomain::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
        $this->domain(InboxesDomain::class)->createMessage($actor, $chat->id, new CreateMessageData('Fix it'));
        $this->travel(1)->seconds();
        $this->domain(ChatDomain::class)->createMark($actor, new CreateChatMarkData($chat->id, ChatMarkType::Working));
        $this->travel(1)->seconds();
        $this->domain(InboxesDomain::class)->createMessage($actor, $chat->id, new CreateMessageData('Done'));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Index')
            ->where('selectedKey', $chat->id)
            ->where('entries.0.text', 'Fix it')
            ->where('entries.1.type', 'mark')
            ->where('entries.2.text', 'Done'));
    }
}

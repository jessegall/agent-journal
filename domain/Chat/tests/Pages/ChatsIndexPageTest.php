<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatsIndexPage::class)]
final class ChatsIndexPageTest extends EngineTestCase
{
    public function test_the_actor_s_inboxes_are_its_chats(): void
    {
        $chat = $this->chat();

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Chats')
            ->where('results.items.0.key', $chat->id)
            ->where('landing.ways.0.line', __('chat.landing.way_line'))
            ->where('frame.actions.primary.href', route('chats.new'))
            ->where('landing.title', 'Chats'));
    }

    public function test_each_chat_carries_how_many_messages_the_viewer_has_not_read(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$different, $viewer]);

        $this->asActor($different, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'One'])));
        $this->asActor($different, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Two'])));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $chat->id)
            ->where('results.items.0.count', 2)
            ->where('frame.itemComponent.path', 'components/list/ChatItem'));
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}

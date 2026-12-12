<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatsIndexPage::class)]
final class ChatsIndexPageTest extends EngineTestCase
{
    public function test_the_actor_s_inboxes_are_its_chats(): void
    {
        $chat = $this->chat();

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/Index')
            ->where('frame.title', 'Chats')
            ->where('results.items.0.key', $chat->id)
            ->where('frame.actions.primary.href', route('chats.new'))
            ->where('frame.start.title', 'Chats'));
    }

    public function test_each_chat_carries_how_many_messages_the_viewer_has_not_read(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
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

        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}

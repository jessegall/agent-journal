<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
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
        $chat = $inboxes->create(label: 'Talk', members: [$different, $viewer]);

        $this->asActor($different, fn () => $inboxes->send($chat->id, 'One'));
        $this->asActor($different, fn () => $inboxes->send($chat->id, 'Two'));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $chat->id)
            ->where('results.items.0.count', 2)
            ->where('frame.itemComponent.path', 'components/list/ChatItem'));
    }

    public function test_an_archived_chat_stands_only_among_the_archived_ones(): void
    {
        $chat = $this->chat();

        $this->domain(InboxesApi::class)->archive($chat->id);

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->etc());

        $this->get('/chats?filter=archived')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $chat->id)
            ->etc());
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
    }
}

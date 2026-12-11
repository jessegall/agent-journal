<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Resources\InboxResource;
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
            ->where('frame.actions.primary.dialog', ChatPageLayout::NEW_CHAT_DIALOG)
            ->where('frame.forms.0.url', route('chats.store')));
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesDomain;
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
            ->where('results.items.0.key', $chat->id));
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesDomain::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}

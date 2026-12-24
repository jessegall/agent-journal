<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Enums\ChatTabStatus;
use Domain\Chat\Http\Resolvers\ChatSwitcherResolver;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatSwitcherResolver::class)]
final class ChatSwitcherResolverTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_list_holds_the_chat_that_needs_you_first_then_the_open_and_the_recent_chats(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $open = $inboxes->create(label: 'Open one', members: [$viewer]);

        $this->travel(1)->seconds();

        $waiting = $inboxes->create(label: 'Waiting one', members: [$viewer]);

        $this->workInRun($viewer, $waiting->id);

        $this->dockQuestion($waiting->id);

        $this->get("/chats/{$open->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.displayStatus', null)
            ->where('layout.tabs.1.isWaiting', true)
            ->where('layout.tabs.1.displayStatus', ChatTabStatus::Waiting->value)
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->where('chatSwitcher.groups.0.label', __('chat.choices.needs_you'))
                ->where('chatSwitcher.groups.0.items.0.key', $waiting->id)
                ->where('chatSwitcher.groups.0.items.0.displayStatus', ChatTabStatus::Waiting->value)
                ->where('chatSwitcher.groups.1.label', __('chat.choices.open'))
                ->where('chatSwitcher.groups.1.items.0.key', $open->id)
                ->where('chatSwitcher.previousKey', $waiting->id)
                ->where('chatSwitcher.chatCount', 2)
                ->where('chatSwitcher.newChatHref', route('chats.new'))));
    }

    public function test_the_words_typed_list_the_chats_whose_name_holds_them(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $open = $inboxes->create(label: 'Garden notes', members: [$viewer]);

        $inboxes->create(label: 'Mail four', members: [$viewer]);

        $this->get("/chats/{$open->id}?find=garden")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->has('chatSwitcher.groups', 1)
                ->has('chatSwitcher.groups.0.items', 1)
                ->where('chatSwitcher.groups.0.items.0.key', $open->id)));
    }
}

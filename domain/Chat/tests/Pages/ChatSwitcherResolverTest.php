<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Enums\ChatTabStatus;
use Domain\Chat\Http\Resolvers\ChatSwitcherResolver;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatSwitcherResolver::class)]
final class ChatSwitcherResolverTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDockItems;
    use SeedsInbox;

    public function test_the_list_holds_the_chat_that_needs_you_first_then_the_open_and_the_recent_chats(): void
    {
        $viewer = $this->actor();
        $open = $this->openInbox('Open one', [$viewer]);

        $this->travel(1)->seconds();

        $waiting = $this->openInbox('Waiting one', [$viewer]);

        $this->dockQuestion($waiting->id);

        $this->get("/chats/{$open->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.tabs.0.displayStatus', null)
            ->where('layout.tabs.1.isWaiting', true)
            ->where('layout.tabs.1.displayStatus', ChatTabStatus::Waiting->value)
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->where('chatSwitcher.groups.0.label', __('chat.choices.open'))
                ->where('chatSwitcher.groups.0.items.0.key', $waiting->id)
                ->where('chatSwitcher.groups.0.items.0.displayStatus', ChatTabStatus::Waiting->value)
                ->where('chatSwitcher.groups.0.items.1.key', $open->id)
                ->where('chatSwitcher.groups.0.items.1.lastWrittenAt', null)
                ->where('chatSwitcher.previousKey', $waiting->id)
                ->where('chatSwitcher.chatCount', 2)
                ->where('chatSwitcher.newChatHref', route('chats.new'))));
    }

    public function test_the_words_typed_list_the_chats_whose_name_holds_them(): void
    {
        $viewer = $this->actor();
        $open = $this->openInbox('Garden notes', [$viewer]);

        $this->openInbox('Mail four', [$viewer]);

        $this->get("/chats/{$open->id}?find=garden")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->has('chatSwitcher.groups', 1)
                ->has('chatSwitcher.groups.0.items', 1)
                ->where('chatSwitcher.groups.0.items.0.key', $open->id)
                ->has('chatSwitcher.groups.0.items.0.lastWrittenAt')));
    }

    public function test_the_words_typed_also_find_the_chats_of_an_agent_by_its_name(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $open = $this->openInbox('Garden notes', [$viewer]);
        $found = $this->openInbox('Webshop', [$viewer, $agent]);

        $this->openInbox('Mail four', [$viewer]);

        $this->get("/chats/{$open->id}?find=".urlencode($agent->name))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                    ->has('chatSwitcher.groups.0.items', 1)
                    ->where('chatSwitcher.groups.0.items.0.key', $found->id)));
    }

    public function test_the_recent_chats_stand_with_the_last_written_first_and_say_when_that_was(): void
    {
        $viewer = $this->actor();
        $open = $this->openInbox('Open one', [$viewer]);
        $older = $this->openInbox('Older', [$viewer]);
        $newer = $this->openInbox('Newer', [$viewer]);

        $this->travel(1)->minutes();

        $this->domain(InboxesApi::class)->send($older->id, 'One more thing.');

        foreach ([$older, $newer] as $closed) {
            $this->dispatch(new HideInboxCommand([$closed->id]));
        }

        $this->get("/chats/{$open->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chatSwitcher', fn (AssertableInertia $reload) => $reload
                ->where('chatSwitcher.groups.1.label', __('chat.choices.recent'))
                ->where('chatSwitcher.groups.1.items.0.key', $older->id)
                ->where('chatSwitcher.groups.1.items.0.lastWrittenAt', now()->toIso8601String())
                ->where('chatSwitcher.groups.1.items.1.key', $newer->id)));
    }
}

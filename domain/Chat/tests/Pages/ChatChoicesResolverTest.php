<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Resolvers\ChatChoicesResolver;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[Tests(ChatChoicesResolver::class)]
final class ChatChoicesResolverTest extends EngineTestCase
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
            ->where('layout.tabs.1.isWaiting', true)
            ->reloadOnly('chatChoices', fn (AssertableInertia $reload) => $reload
                ->where('chatChoices.groups.0.label', __('chat.choices.needs_you'))
                ->where('chatChoices.groups.0.items.0.key', $waiting->id)
                ->where('chatChoices.groups.1.label', __('chat.choices.open'))
                ->where('chatChoices.groups.1.items.0.key', $open->id)
                ->where('chatChoices.previousKey', $waiting->id)
                ->where('chatChoices.chatCount', 2)
                ->where('chatChoices.newChatHref', route('chats.new'))));
    }

    public function test_the_words_typed_list_the_chats_whose_name_holds_them(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $open = $inboxes->create(label: 'Garden notes', members: [$viewer]);

        $inboxes->create(label: 'Mail four', members: [$viewer]);

        $this->get("/chats/{$open->id}?find=garden")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chatChoices', fn (AssertableInertia $reload) => $reload
                ->has('chatChoices.groups', 1)
                ->has('chatChoices.groups.0.items', 1)
                ->where('chatChoices.groups.0.items.0.key', $open->id)));
    }
}

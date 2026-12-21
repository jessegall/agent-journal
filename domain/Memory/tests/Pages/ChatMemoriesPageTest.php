<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Http\Screens\Attributes\ChildScreen;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Http\Pages\ChatMemoriesPage;
use Domain\Memory\Http\Pages\ChatMemoryPage;
use Domain\Memory\Models\Memory;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatMemoriesPage::class)]
#[CoversClass(ChatMemoryPage::class)]
final class ChatMemoriesPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_tab_lists_the_memories_of_the_agents_in_the_chat_each_opening_beside_it(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor(), $agent])->id;

        $this->asActor($agent, fn () => $this->remember('Light', 2));
        $this->asActor($agent, fn () => $this->remember('Heavy', 8));
        $this->asActor($this->agentActor(), fn () => $this->remember('Of another', 5));

        $heavy = Memory::query()->where('text', 'Heavy')->sole();
        $address = route('chats.memories.show', ['inbox' => $chatId, 'record' => $heavy->id]);

        $this->get(route('chats.memories', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(ChatMemoriesPage::class)->key)
            ->has('items', 2)
            ->where('items.0.label', 'Heavy')
            ->where('items.0.href', $address)
            ->where('items.1.label', 'Light'));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.backHref', route('chats.memories', ['inbox' => $chatId]))
            ->has('record.title'));
    }

    private function remember(string $text, int $weight): void
    {
        $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new($text, $weight)));
    }
}

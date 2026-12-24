<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Http\Screens\Attributes\ChildScreen;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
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
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$viewer, $agent])->id;

        $this->asActor($agent, fn () => $this->remember('Light', 2));
        $this->asActor($agent, fn () => $this->remember('Heavy', 8));
        $this->asActor($this->agentActor(), fn () => $this->remember('Of another', 5));

        $heavy = Memory::query()->where('text', 'Heavy')->sole();

        $address = route('chats.memories.show', [
            'inbox' => $chatId,
            'record' => $heavy->id,
        ]);

        $this->get(route('chats.memories', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatMemoriesPage::class)->key)
            ->has('items.items', 2)
            ->where('items.items.0.label', 'Heavy')
            ->where('items.items.0.href', $address)
            ->where('items.items.1.label', 'Light'));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.backHref', route('chats.memories', ['inbox' => $chatId]))
            ->has('record.title'));
    }

    public function test_a_second_user_in_the_chat_finds_no_memories_of_an_agent_of_the_first(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$first, $agent, $second]);

        $this->asActor($agent, fn () => $this->remember('Heavy', 8));
        $this->actingAs($second);
        $this->current()->actAs($second);

        $this->get(route('chats.memories', ['inbox' => $inbox->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->has('items.items', 0),
        );
    }

    public function test_a_permanent_memory_stands_first_in_a_group_of_its_own_and_a_user_lets_it_fade_again(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$viewer, $agent])->id;

        $this->asActor($agent, fn () => $this->remember('Heavy', 8));
        $this->asActor($agent, fn () => $this->remember('For good', 2));

        $memory = Memory::query()->where('text', 'For good')->sole();
        $makePermanent = $this->actionOf($memory, 'memory.actions.make_permanent');

        $this->post($makePermanent)->assertRedirect();

        $this->get(route('chats.memories', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.label', 'For good')
            ->where('items.items.0.group.label', MemoryStatus::Permanent->label())
            ->where('items.items.0.line', null)
            ->where('items.items.1.label', 'Heavy'));

        $this->post($this->actionOf($memory->refresh(), 'memory.actions.let_fade'))->assertRedirect();

        $this->assertSame(MemoryStatus::Active, $memory->refresh()->status);
    }

    /**
     * The address the action of the memory posts to, by the text key of its label.
     */
    private function actionOf(Memory $memory, string $label): string
    {
        return collect($memory->recordActions()->actions)->firstWhere('label', __($label))->href->get();
    }

    /**
     * @return void
     */
    private function remember(string $text, int $weight): void
    {
        $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new($text, $weight)));
    }
}

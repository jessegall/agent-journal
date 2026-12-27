<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\AgentChatMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentChatMenuExtension::class)]
final class AgentChatMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;

    public function test_an_agent_without_a_chat_leads_with_the_page_that_starts_one(): void
    {
        $this->actor();

        $agent = $this->agent();

        $this->assertSame(route('chats.new'), $this->leadingHrefOf($agent->id));
        $this->assertNull($this->panelsOf($agent->id));
    }

    public function test_the_menu_keeps_to_the_open_chat_and_elsewhere_to_the_newest_with_who_asks(): void
    {
        $actor = $this->actor();
        $agent = $this->agent();
        $earlier = $this->chatOf($actor, $agent);
        $newest = $this->chatOf($actor, $agent);

        $this->chatOf($agent, $this->agent());

        $this->assertMenuOpens($earlier, route('chats.show', $earlier, false), $agent->id);
        $this->assertMenuOpens($newest, route('chats.index', absolute: false), $agent->id);
    }

    /**
     * Asserts that the agent's menu, opened on the page at the address, leads with the chat.
     */
    private function assertMenuOpens(string $chatId, string $address, string $agentId): void
    {
        $mark = RecordMenu::KEY.'/'.rawurlencode("agent:{$agentId}");
        $href = 'menuReply.menu.groups.0.items.0.action.page.href';

        $this->get("{$address}?menuTarget={$mark}&menuOpening=first")->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.groups.0.key', MenuGroupData::LEADING)
                ->where($href, route('chats.show', $chatId))),
        );
    }

    /**
     * Starts a chat between the two, a minute after the one before it, and gives its id.
     */
    private function chatOf(Actor $actor, Actor $other): string
    {
        $this->travel(1)->minutes();

        return $this->openInbox('Talk', [$actor, $other])->id;
    }

    /**
     * The address of the first leading action of the agent's menu.
     */
    private function leadingHrefOf(string $agentId): string
    {
        $leading = array_find(
            $this->groupsOf($agentId),
            static fn (array $group): bool => $group['key'] === MenuGroupData::LEADING,
        );

        return $leading['items'][0]['action']['page']['href'];
    }

    /**
     * The group of the agent's menu that opens its chat's panels; none while it has no chat.
     *
     * @param  string  $agentId
     * @return array<string, mixed>|null
     */
    private function panelsOf(string $agentId): array|null
    {
        return array_find($this->groupsOf($agentId), static fn (array $group): bool => $group['key'] === 'chat-panels');
    }

    /**
     * The groups of the agent's menu as the signed-in actor opens it.
     *
     * @param  string  $agentId
     * @return list<array<string, mixed>>
     */
    private function groupsOf(string $agentId): array
    {
        $request = new MenuRequest(RecordMenu::KEY, "agent:{$agentId}", $this->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
    }

    /**
     * An agent on its own actor.
     */
    private function agent(): AgentResource
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}

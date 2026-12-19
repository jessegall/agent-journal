<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\AgentChatMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Tests(AgentChatMenuExtension::class)]
final class AgentChatMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_an_agent_without_a_chat_leads_with_the_page_that_starts_one(): void
    {
        $this->actor();

        $agent = $this->agent();

        $this->assertSame(route('chats.new'), $this->leadingHrefOf($agent->id));
        $this->assertNull($this->panelsOf($agent->id));
    }

    public function test_an_agent_with_a_chat_leads_with_its_newest_chat_and_offers_its_activity_and_terminal(): void
    {
        $actor = $this->actor();

        $agent = $this->agent();
        $participant = $this->domain(ActorsApi::class)->findOrFail($agent->actorId);

        $this->domain(InboxesApi::class)->create(label: 'Earlier talk', members: [$actor, $participant]);

        $this->travel(1)->minutes();

        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $participant]);

        $panels = array_column(array_column($this->panelsOf($agent->id)['items'] ?? [], 'action'), 'page');

        $this->assertSame(route('chats.show', $chat->id), $this->leadingHrefOf($agent->id));

        $this->assertSame([
            route('chats.activity', $chat->id),
            route('chats.terminal', $chat->id),
        ], array_column($panels, 'href'));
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
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        return $this->dispatch(
            new CreateAgentCommand(
                $participant->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}

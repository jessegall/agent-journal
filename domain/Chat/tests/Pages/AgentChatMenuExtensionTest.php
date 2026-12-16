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
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(AgentChatMenuExtension::class)]
final class AgentChatMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_an_agent_without_a_chat_leads_with_the_page_that_starts_one(): void
    {
        $this->actor();

        $agent = $this->agent();

        $this->assertSame(route('chats.new'), $this->leadingHrefOf($agent->id));
    }

    public function test_an_agent_with_a_chat_leads_with_its_newest_chat(): void
    {
        $actor = $this->actor();

        $agent = $this->agent();
        $participant = $this->domain(ActorsApi::class)->findOrFail($agent->actorId);

        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [
            $actor,
            $participant,
        ]);

        $this->assertSame(route('chats.show', $chat->id), $this->leadingHrefOf($agent->id));
    }

    /**
     * The address of the first leading action of the agent's menu.
     */
    private function leadingHrefOf(string $agentId): string
    {
        $request = MenuRequest::from([
            'key' => RecordMenu::KEY,
            'subject' => "agent:{$agentId}",
            'actor' => $this->actor(),
        ]);

        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
        $leading = array_find($groups, static fn (array $group): bool => $group['key'] === MenuGroupData::LEADING);

        return $leading['items'][0]['action']['page']['href'];
    }

    /**
     * An agent on its own actor.
     */
    private function agent(): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        return $this->domain(AgentsApi::class)->create($participant, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));
    }
}

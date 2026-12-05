<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Controllers\ChatController;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a chat with one of its agents' terminal next to it: a child page of the chat at its own address.
 */
#[TestsRoute('GET', 'chat.agent-terminal')]
final class ChatControllerAgentTerminalGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_names_the_agent_and_its_terminal_panel(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $values = ['conversation' => $inbox->id, 'agent' => $agent->id];

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-terminal', $values))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.selectedInboxId', $inbox->id)
                ->where('panel.key', 'terminal')
                ->where('panel.agentId', $agent->id)
                ->where('panel.component.path', 'components/terminal/AgentTerminalView')
                ->where('terminal.agentName', 'Agent 2')
                ->has('terminal.commands', 0)
                ->where('target.id', $agent->id)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')->pairChatOf('Owner', 'Agent 2');
        $values = ['conversation' => $inbox->id, 'agent' => $journal->agentCalled('Agent 2')->id];

        return RouteCall::as(Caller::User)->parameters($values);
    }
}

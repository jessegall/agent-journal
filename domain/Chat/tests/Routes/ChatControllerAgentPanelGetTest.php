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
 * The owner opens a chat with one of its agents' panels beside it, by its own address.
 */
#[TestsRoute('GET', 'chat.agent-panel')]
final class ChatControllerAgentPanelGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_names_the_panel_its_address_opens_beside_the_chat(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $values = ['conversation' => $inbox->id, 'agent' => $agent->id, 'beside' => 'activity'];

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-panel', $values))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
                ->where('chat.selectedInboxId', $inbox->id)
                ->where('beside.panel', 'activity')
                ->where('beside.agentId', $agent->id)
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
        $values = ['conversation' => $inbox->id, 'agent' => $journal->agentCalled('Agent 2')->id, 'beside' => 'terminal'];

        return RouteCall::as(Caller::User)->parameters($values);
    }
}

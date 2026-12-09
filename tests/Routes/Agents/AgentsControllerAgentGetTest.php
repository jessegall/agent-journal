<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Resolvers\Agents\AgentResolver;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's General tab beside the Agents list: its header with its tabs, and what it runs on now.
 */
#[TestsRoute('GET', 'agents.agent')]
final class AgentsControllerAgentGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_general_tab_sends_the_header_its_tabs_and_what_the_agent_runs_on(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer')->subagent('Writer', 'Reader');
        $writer = $this->journal->agentCalled('Writer');
        $session = AgentResolver::one($writer->id)->resolve()->liveSession;

        $address = route('agents.agent', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('target.id', $writer->id)
                ->where('target.liveSessionId', $session?->id)
                ->where('target.tabs.0.key', 'general')
                ->where('target.tabs.0.href', route('agents.agent', ['agent' => $writer->id], false))
                ->where('target.tabs.2.key', 'subagents')
                ->where('target.tabs.2.count', 1)
                ->where('target.tabs.2.only', fn ($only) => in_array('subagentItems', [...$only], true)
                    && ! in_array('target', [...$only], true))
                ->has('target.actions')
                ->where('facts.sessionModel', $session?->model)
                ->where('layout.selectedKey', $writer->id)
                ->where('layout.slotComponent.path', 'pages/agents/partials/AgentShow')
                ->where('tab', 'general')
                ->where('tabComponent.path', 'pages/agents/partials/AgentGeneralTab')
                ->missing('sessionItems')
                ->missing('subagentItems')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Writer')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $journal->agentCalled('Writer')->id])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

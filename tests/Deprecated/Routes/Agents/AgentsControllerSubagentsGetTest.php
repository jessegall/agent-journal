<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Resolvers\Agents\AgentResolver;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's Subagents tab at its own address: the subagents it started, and nothing of the other tabs.
 */
#[TestsRoute('GET', 'agents.subagents')]
final class AgentsControllerSubagentsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_subagents_tab_sends_only_its_records(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer')->subagent('Writer', 'Reader');
        $writer = $this->journal->agentCalled('Writer');
        $session = AgentResolver::one($writer->id)->resolve()->liveSession;

        $address = route('agents.subagents', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('agent.id', $writer->id)
                ->where('subagentItems.0.label', 'Reader')
                ->where('selectedKey', $writer->id)
                ->where('tab', 'subagents')
                ->missing('facts')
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

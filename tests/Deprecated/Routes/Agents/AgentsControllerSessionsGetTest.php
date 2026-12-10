<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Http\ChildPages\ChildPagePropertyReader;
use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Http\Pages\Agents\AgentSessionsPage;
use App\Resolvers\Agents\AgentResolver;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's Session history tab at its own address: every session it ran under, and nothing of the other tabs.
 */
#[TestsRoute('GET', 'agents.sessions')]
final class AgentsControllerSessionsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_sessions_tab_sends_only_its_records(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer')->subagent('Writer', 'Reader');
        $writer = $this->journal->agentCalled('Writer');
        $session = AgentResolver::one($writer->id)->resolve()->liveSession;

        $address = route('agents.sessions', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('agent.id', $writer->id)
                ->where('sessionItems.0.id', $session?->id)
                ->where('selectedKey', $writer->id)
                ->where('tab', 'sessions')
                ->missing('facts')
                ->etc(),
        );
    }

    public function test_a_visit_from_another_tab_of_the_agent_reads_only_the_sessions_tab_properties(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $address = route('agents.sessions', ['agent' => $writer->id]);

        $only = $this->app->make(ChildPagePropertyReader::class)->selectedBySibling(AgentSessionsPage::class);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->reload(
                fn (AssertableInertia $child) => $child->has('sessionItems')
                    ->where('tab', 'sessions')
                    ->missing('agent')
                    ->missing('liveSessionId')
                    ->missing('actions')
                    ->missing('results')
                    ->missing('frame')
                    ->missing('filters')
                    ->missing('selectedKey')
                    ->etc(),
                only: $only,
            ),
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

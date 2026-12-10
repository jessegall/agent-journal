<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Resolvers\Agents\AgentResolver;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->where('agent.id', $writer->id)
                ->where('liveSessionId', $session?->id)
                ->where('agent.tabs.0.key', 'general')
                ->where('agent.tabs.0.href', route('agents.agent', ['agent' => $writer->id], false))
                ->where('agent.tabs.2.key', 'subagents')
                ->where('agent.tabs.2.count', 1)
                ->where('agent.tabs.2.only', fn ($only) => in_array('subagentItems', [...$only], true)
                    && array_intersect(['agent', 'liveSessionId', 'actions'], [...$only]) === [])
                ->has('actions')
                ->missing('target')
                ->where('facts.sessionModel', $session?->model)
                ->where('selectedKey', $writer->id)
                ->where('frame.slotComponent.path', 'pages/agents/partials/AgentShow')
                ->where('tab', 'general')
                ->where('tabComponent.path', 'pages/agents/partials/AgentGeneralTab')
                ->missing('sessionItems')
                ->missing('subagentItems')
                ->etc(),
        );
    }

    public function test_the_live_session_id_alone_runs_the_newest_running_session_read(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $session = AgentResolver::one($writer->id)->resolve()->liveSession;
        DB::enableQueryLog();

        $this->actingAs($this->journal->ownerUser())->get(route('agents.agent', ['agent' => $writer->id]))->assertInertia(
            function (AssertableInertia $page) use ($session) {
                DB::flushQueryLog();
                $page->reloadOnly('liveSessionId', fn (AssertableInertia $reload) => $reload
                    ->where('liveSessionId', $session?->id)
                    ->missing('agent')
                    ->missing('actions')
                    ->etc());
                $sessionReads = $this->runningSessionReadCount();
                DB::flushQueryLog();
                $page->reloadOnly('agent', fn (AssertableInertia $reload) => $reload
                    ->where('agent.name', 'Writer')
                    ->missing('liveSessionId')
                    ->missing('actions')
                    ->etc());

                $this->assertGreaterThan($this->runningSessionReadCount(), $sessionReads);
            },
        );
    }

    public function test_the_actions_alone_hold_only_the_actions(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $this->actingAs($this->journal->ownerUser())->get(route('agents.agent', ['agent' => $writer->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('actions', fn (AssertableInertia $reload) => $reload
                ->has('actions')
                ->missing('agent')
                ->missing('liveSessionId')
                ->etc()),
        );
    }

    /**
     * The reads of running sessions only; the sessions tab reads every session for its count.
     */
    private function runningSessionReadCount(): int
    {
        $statements = array_column(DB::getQueryLog(), 'query');
        $sessionReads = array_filter($statements, fn (string $sql) => str_contains($sql, 'from "agent_sessions"'));

        return count(array_filter($sessionReads, fn (string $sql) => str_contains($sql, '"status" in')));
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

<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Models\AgentSession;
use App\Http\Layouts\Agents\AgentsPageLayout;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
        $session = AgentSession::findLiveOf($writer->id);

        $address = route('agents.sessions', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('target.id', $writer->id)
                ->where('sessionItems.0.id', $session?->id)
                ->where('layout.selectedKey', $writer->id)
                ->where('tab', 'sessions')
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
}

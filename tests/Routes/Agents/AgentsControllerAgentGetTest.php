<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Models\AgentSession;
use App\Http\Controllers\Agents\AgentsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner reads one agent beside the Agents list: what it runs on now, its session history and its subagents.
 */
#[TestsRoute('GET', 'agents.agent')]
final class AgentsControllerAgentGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_reader_sends_the_current_program_the_session_history_and_the_subagents(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Writer')->subagent('Writer', 'Reader');
        $writer = $this->journal->agentCalled('Writer');
        $session = AgentSession::findLiveOf($writer->id);

        $address = route('agents.agent', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsController::PAGE)
                ->where('shown.id', $writer->id)
                ->where('shown.sessionModel', $session?->model)
                ->where('shown.sessions.0.id', $session?->id)
                ->where('shown.subagents.0.label', 'Reader')
                ->has('shown.lists')
                ->has('shown.actions')
                ->where('layout.selectedKey', $writer->id)
                ->where('tab', 'general')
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

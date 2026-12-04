<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Http\Controllers\Agents\AgentsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a tab of one agent beside the Agents list by its own address.
 */
#[TestsRoute('GET', 'agents.agent-tab')]
final class AgentsControllerAgentTabGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_reader_opens_at_the_tab_its_address_names(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $address = route('agents.agent-tab', ['agent' => $writer->id, 'tab' => 'sessions']);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsController::PAGE)
                ->where('shown.id', $writer->id)
                ->where('tab', 'sessions')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Writer')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $journal->agentCalled('Writer')->id, 'tab' => 'sessions'])
            ->hiddenFrom('Member');
    }
}

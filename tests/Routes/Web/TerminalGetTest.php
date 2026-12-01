<?php

declare(strict_types=1);

namespace Tests\Routes\Web;

use App\Http\Controllers\Terminal\TerminalPageController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\OpensTerminalRuntimes;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Terminals\TakesTerminalControl;

/**
 * The owner opens an agent's terminal window.
 */
#[TestsRoute('GET', 'web.terminal')]
final class TerminalGetTest extends GuardedRouteEntryTestCase
{
    use OpensTerminalRuntimes;
    use TakesTerminalControl;

    public function test_the_page_names_the_agent_of_its_route(): void
    {
        $this->journal->owner()->installProfiles();
        $agent = $this->controllableRuntime()->session->agent_id;

        $this->actingAs($this->journal->ownerUser())->get(route('web.terminal', ['agent' => $agent]).'?agent=ignored')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(TerminalPageController::PAGE)
                ->where('terminal.agentId', $agent)
                // With no domain offering chats there is no way back to one.
                ->where('conversationUrl', null));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User)->parameters([
            'agent' => $this->controllableRuntime()->session->agent_id,
        ]);
    }
}

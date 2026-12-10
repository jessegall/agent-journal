<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Http\ChildPages\ChildPagePropertyReader;
use App\Deprecated\Http\Layouts\Agents\AgentsPageLayout;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentTerminalSheetPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's Terminal in a sheet beside the agent's own page, its General tab still chosen under it; a
 * visit from the agent's page reads only the sheet page's properties.
 */
#[TestsRoute('GET', 'agents.terminal')]
final class AgentSheetsControllerTerminalGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_agent_page_opens_the_terminal_sheet_beside_its_general_tab(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('agents.terminal', ['agent' => $agent->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('agent.id', $agent->id)
                ->where('tab', 'general')
                ->where('sheet.key', 'terminal')
                ->where('sheet.component.path', 'components/terminal/AgentTerminalView')
                ->where('terminal.agentName', 'Agent 2')
                ->has('results')
                ->etc());
    }

    public function test_a_visit_from_the_agent_page_reads_only_the_sheet_page_properties(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');

        $only = $this->app->make(ChildPagePropertyReader::class)->selectedBySibling(AgentTerminalSheetPage::class);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('agents.terminal', ['agent' => $agent->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reload(
                fn (AssertableInertia $sheet) => $sheet->where('sheet.key', 'terminal')
                    ->has('terminal')
                    ->missing('facts')
                    ->missing('agent')
                    ->missing('results')
                    ->missing('frame')
                    ->etc(),
                only: $only,
            ));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $journal->agentCalled('Agent 2')->id])
            ->hiddenFrom('Member');
    }
}

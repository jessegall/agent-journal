<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Http\ChildPages\ChildPagePropertyReader;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Agents\AgentsPageLayout;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentActivitySheetPage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * The owner opens an agent's Recent activity in a sheet beside the agent's own page, its General tab still chosen under it; a
 * visit from the agent's page reads only the sheet page's properties.
 */
#[TestsRoute('GET', 'agents.activity')]
final class AgentSheetsControllerActivityGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_agent_page_opens_the_activity_sheet_beside_its_general_tab(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('agents.activity', ['agent' => $agent->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('agent.id', $agent->id)
                ->where('tab', 'general')
                ->where('sheet.key', 'activity')
                ->where('sheet.component.path', 'components/toolLog/AgentActivityView')
                ->where('activity.agentName', 'Agent 2')
                ->has('results')
                ->etc());
    }

    public function test_a_visit_from_the_agent_page_reads_the_sheet_but_not_the_tool_call_or_the_loaded_tab(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');

        $only = $this->app->make(ChildPagePropertyReader::class)->selectedBySibling(AgentActivitySheetPage::class);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('agents.activity', ['agent' => $agent->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reload(
                fn (AssertableInertia $sheet) => $sheet->where('sheet.key', 'activity')
                    ->has('activity')
                    ->missing('facts')
                    ->missing('toolCall')
                    ->missing('agent')
                    ->missing('results')
                    ->missing('frame')
                    ->etc(),
                only: $only,
            ));
    }

    public function test_the_activity_is_read_again_only_when_its_agent_records_a_call(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $listenedTo = PageData::ToolCalls->eventNameFor($agent->id);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('agents.activity', ['agent' => $agent->id]))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['activity']['listeners'][0]['events']
                === [$listenedTo]);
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

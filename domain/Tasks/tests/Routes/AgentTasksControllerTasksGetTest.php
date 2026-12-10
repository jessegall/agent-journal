<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Assignments\Commands\Assign\AssignCommand;
use App\Http\Layouts\Agents\AgentsPageLayout;
use App\Http\Requests\Agents\AgentsRequest;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's Tasks tab, which the Tasks domain adds to every agent's page, at its own address.
 */
#[TestsRoute('GET', 'agents.tasks')]
final class AgentTasksControllerTasksGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_tab_sends_its_list_and_is_one_of_the_agent_s_tabs(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $address = route('agents.tasks', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('agent.id', $writer->id)
                ->where('tab', 'tasks')
                ->where('list.key', 'tasks')
                ->where('tabComponent.path', 'pages/agents/partials/AgentRecordTab')
                ->where('agent.tabs', fn ($tabs): bool => in_array('tasks', array_column($tabs->all(), 'key'), true))
                ->missing('facts')
                ->etc(),
        );
    }

    public function test_the_tab_sends_only_the_agent_s_tasks_and_its_search_narrows_them(): void
    {
        $this->journal->installInboxes()->owner()->installProfiles()->idleAgent('Reader')->idleAgent('Writer');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)
            ->task('Read the code')
            ->task('Read the docs')
            ->task('Write the docs');
        $this->assignTo('Reader', $tasks->taskCalled('Read the code')->assignmentIdentity());
        $this->assignTo('Reader', $tasks->taskCalled('Read the docs')->assignmentIdentity());
        $this->assignTo('Writer', $tasks->taskCalled('Write the docs')->assignmentIdentity());
        $reader = $this->journal->agentCalled('Reader')->id;
        $codeTask = (string) $tasks->taskCalled('Read the code')->number;

        $this->actingAs($this->journal->ownerUser())->get(route('agents.tasks', ['agent' => $reader]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('records.total', 2)->has('records.items', 2)->etc(),
        );
        $searched = route('agents.tasks', ['agent' => $reader, 'search' => 'code']);
        $this->actingAs($this->journal->ownerUser())->get($searched)->assertInertia(
            fn (AssertableInertia $page) => $page->where('records.total', 1)->where('records.items.0.key', $codeTask)->etc(),
        );
    }

    public function test_the_tab_s_records_say_where_their_page_sits_so_the_infinite_scroll_loads_the_next(): void
    {
        $this->journal->installInboxes()->owner()->installProfiles()->idleAgent('Reader');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Read the code')->task('Read the docs');
        $this->assignTo('Reader', $tasks->taskCalled('Read the code')->assignmentIdentity());
        $this->assignTo('Reader', $tasks->taskCalled('Read the docs')->assignmentIdentity());
        $reader = $this->journal->agentCalled('Reader')->id;

        $first = $this->actingAs($this->journal->ownerUser())->get(route('agents.tasks', ['agent' => $reader]));
        $second = $this->actingAs($this->journal->ownerUser())->get(route('agents.tasks', ['agent' => $reader, 'page' => 2]));

        $this->assertSame(
            [[AgentsRequest::PAGE, null, null, 1], [AgentsRequest::PAGE, 1, null, 2]],
            [$this->scrollOf($first->viewData('page')), $this->scrollOf($second->viewData('page'))],
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Writer')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $journal->agentCalled('Writer')->id])
            ->hiddenFrom('Member');
    }

    private function assignTo(string $agent, RecordIdentity $task): void
    {
        $holder = $this->journal->agentCalled($agent)->assigneeIdentity();

        $this->journal->asOwner(new AssignCommand($holder, $task));
    }

    /**
     * The records' scroll metadata, which Inertia's assertable page leaves out, read from the page Inertia rendered.
     *
     * @param  array<string, mixed>  $page
     * @return list<int|string|null>
     */
    private function scrollOf(array $page): array
    {
        $records = $page['scrollProps']['records'];

        return [$records['pageName'], $records['previousPage'], $records['nextPage'], $records['currentPage']];
    }
}

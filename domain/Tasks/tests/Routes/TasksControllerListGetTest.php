<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Http\Enums\PageData;
use App\Http\Middleware\Web\SelectProject;
use Domain\Tasks\Http\Layouts\Tasks\TasksPageLayout;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the list of tasks.
 */
#[TestsRoute('GET', 'tasks.list')]
final class TasksControllerListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_lays_out_the_tasks_its_search_and_filter_find(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $tasks = $journal->fixtures(TaskFixtureBuilder::class);
        $tasks->createTask('An example');
        $tasks->createTask('Something else');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['q' => 'example', 'filter' => 'open']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TasksPageLayout::COMPONENT)
                ->where('layout.search.words', 'example')
                ->where('layout.total', 1)
                ->where('layout.items.0.line', 'Journal · Open')
                ->where('layout.filters.0.label', 'Open')
                ->where('layout.filters.0.isCurrent', true)
                ->where('layout.filters.2.isCurrent', false)
                ->etc(),
        );
    }

    public function test_a_list_with_no_task_at_all_is_blank_but_a_filtered_empty_one_is_not(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.isBlank', true)->etc(),
        );
        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['filter' => 'done']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.isBlank', false)->etc(),
        );
    }

    public function test_done_tasks_are_left_out_of_the_open_ones(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(TaskFixtureBuilder::class)->createTask('An example');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['filter' => 'done']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.total', 0)->where('layout.filters.1.isCurrent', true)->etc(),
        );
    }

    public function test_without_a_selected_project_the_list_follows_the_global_tasks_event(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['layout']['listeners'][0]['events']
                === [PageData::TasksList->eventName()]);
    }

    public function test_a_selected_project_keeps_the_global_tasks_event_as_task_facts_name_no_project(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Library');
        $projectId = $journal->projectCalled('Library')->id;

        $this->actingAs($journal->ownerUser())
            ->withHeader(SelectProject::HEADER, $projectId)
            ->get(route('tasks.list'))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['layout']['listeners'][0]['events']
                === [PageData::TasksList->eventName()]);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

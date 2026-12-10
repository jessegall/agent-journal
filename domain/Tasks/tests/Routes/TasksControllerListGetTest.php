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
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->where('filters.search.words', 'example')
                ->where('results.total', 1)
                ->where('results.items.0.line', 'Journal · Open')
                ->where('filters.choices.0.label', 'Open')
                ->where('filters.choices.0.isCurrent', true)
                ->where('filters.choices.2.isCurrent', false)
                ->etc(),
        );
    }

    public function test_a_list_with_no_task_at_all_is_blank_but_a_filtered_empty_one_is_not(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.isBlank', true)->etc(),
        );
        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['filter' => 'done']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.isBlank', false)->etc(),
        );
    }

    public function test_done_tasks_are_left_out_of_the_open_ones(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(TaskFixtureBuilder::class)->createTask('An example');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['filter' => 'done']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('results.total', 0)->where('filters.choices.1.isCurrent', true)->etc(),
        );
    }

    public function test_a_filter_reloads_the_results_and_the_filter_choices_alone(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(TaskFixtureBuilder::class)->createTask('An example');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['filter' => 'done']))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('results', fn (AssertableInertia $reload) => $reload
                    ->where('results.total', 0)
                    ->where('results.items', [])
                    ->missing('frame')
                    ->missing('selectedKey')
                    ->etc())
                ->reloadOnly('filters', fn (AssertableInertia $reload) => $reload
                    ->where('filters.choices.1.isCurrent', true)
                    ->missing('results')
                    ->missing('frame')
                    ->etc()),
        );
    }

    public function test_paging_reloads_only_the_results_and_reads_no_frame_or_filters(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $tasks = $journal->fixtures(TaskFixtureBuilder::class);
        $tasks->createTask('First');
        $tasks->createTask('Second');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('frame.forms')
                ->has('filters.choices')
                ->reloadOnly('results', fn (AssertableInertia $reload) => $reload
                    ->has('results.items', 2)
                    ->where('results.total', 2)
                    ->missing('frame')
                    ->missing('filters')
                    ->missing('selectedKey')
                    ->etc()),
        );
    }

    public function test_a_frame_reload_holds_the_frame_and_counts_no_results(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(TaskFixtureBuilder::class)->createTask('First');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('frame', fn (AssertableInertia $reload) => $reload
                    ->has('frame.title')
                    ->missing('results')
                    ->missing('filters')
                    ->etc()),
        );
    }

    public function test_a_page_past_the_last_shows_the_last_page_and_count_and_rows_agree(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $tasks = $journal->fixtures(TaskFixtureBuilder::class);
        $tasks->createTask('First');
        $tasks->createTask('Second');
        $tasks->createTask('Third');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['page' => 99]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.pager.page', 1)
                ->where('results.pager.lastPage', 1)
                ->where('results.total', 3)
                ->has('results.items', 3)
                ->etc(),
        );
    }

    public function test_a_list_that_matches_nothing_has_one_empty_page_and_no_links(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.total', 0)
                ->where('results.items', [])
                ->where('results.pager.page', 1)
                ->where('results.pager.lastPage', 1)
                ->where('results.pager.first_page_url', null)
                ->where('results.pager.prev_page_url', null)
                ->where('results.pager.next_page_url', null)
                ->where('results.pager.last_page_url', null)
                ->etc(),
        );
    }

    public function test_without_a_selected_project_the_list_follows_the_global_tasks_event(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['results']['listeners'][0]['events']
                === [PageData::TasksList->eventName()]);
    }

    public function test_a_selected_project_keeps_the_global_tasks_event_as_task_facts_name_no_project(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Library');
        $projectId = $journal->projectCalled('Library')->id;

        $this->actingAs($journal->ownerUser())
            ->withHeader(SelectProject::HEADER, $projectId)
            ->get(route('tasks.list'))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['results']['listeners'][0]['events']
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

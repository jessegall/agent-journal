<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\Enums\TaskStatus;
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
 * The owner opens a task's page.
 */
#[TestsRoute('GET', 'tasks.task')]
final class TasksControllerTaskGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_task_opens_in_the_reader_beside_the_list_at_its_waits(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(TasksPageLayout::COMPONENT)
                ->has('results.items', 1)
                ->where('task.number', (string) $task->number)
                ->where('task.title', 'Ship the dock')
                ->where('tab', 'waits')
                ->has('waitActions')
                ->missing('logs')
                ->missing('proofs')
                ->missing('excerpt')
                ->etc());
    }

    public function test_a_task_being_worked_on_offers_its_finish_and_no_start(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $tasks = $journal->fixtures(TaskFixtureBuilder::class)->taskIn('Ship the dock', TaskStatus::Started);

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $tasks->taskCalled('Ship the dock')->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('actions.offersStart', false)
                ->where('actions.canStart', false)
                ->where('actions.canFinish', true)
                ->missing('actions.startReason')
                ->etc());
    }

    public function test_a_skipped_wait_names_who_skipped_it_and_the_status_of_its_task(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $tasks = $journal->fixtures(TaskFixtureBuilder::class)
            ->taskIn('Design', TaskStatus::Open)
            ->taskIn('Ship', TaskStatus::Open)
            ->waitFor('Ship', 'Design')
            ->skipWait('Ship', 'Design', 'Not needed.');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $tasks->taskCalled('Ship')->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('dependencies.waitsFor.0.skippedBy', $journal->ownerUser()->name)
                ->where('dependencies.waitsFor.0.status', TaskStatus::Open->value)
                ->etc());
    }

    public function test_the_list_alone_opens_no_task(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TasksPageLayout::COMPONENT)->missing('task')->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number]);
    }
}

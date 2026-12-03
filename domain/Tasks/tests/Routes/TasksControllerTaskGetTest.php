<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Controllers\TasksController;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a task's page.
 */
#[TestsRoute('GET', 'tasks.task')]
final class TasksControllerTaskGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_task_opens_in_the_reader_beside_the_list_at_its_waits(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(TasksController::PAGE)
                ->has('layout.rows', 1)
                ->where('reader.task.number', (string) $task->number)
                ->where('reader.task.title', 'Ship the dock')
                ->where('reader.tab', 'waits')
                ->has('reader.task.waitActions')
                ->missing('reader.task.logs')
                ->missing('reader.task.proofs')
                ->where('reader.excerpt', null)
                ->etc());
    }

    public function test_the_brief_arrives_with_its_markdown_drawn_as_safe_html(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock', 'Done when **ready** <b>now</b>');

        $html = $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $task->number, 'tab' => 'brief']))
            ->inertiaProps('reader.task.briefHtml');

        $this->assertSame([true, false], [str_contains($html, '<strong>ready</strong>'), str_contains($html, '<b>')]);
    }

    public function test_a_task_being_worked_on_offers_its_finish_and_no_start(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $tasks = $journal->fixtures(TaskFixtures::class)->taskIn('Ship the dock', TaskStatus::Started);

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $tasks->taskCalled('Ship the dock')->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.task.actions.offersStart', false)
                ->where('reader.task.actions.canStart', false)
                ->where('reader.task.actions.canFinish', true)
                ->missing('reader.task.actions.startReason')
                ->etc());
    }

    public function test_a_skipped_wait_names_who_skipped_it_and_the_status_of_its_task(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $tasks = $journal->fixtures(TaskFixtures::class)
            ->taskIn('Design', TaskStatus::Open)
            ->taskIn('Ship', TaskStatus::Open)
            ->waitFor('Ship', 'Design')
            ->skipWait('Ship', 'Design', 'Not needed.');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $tasks->taskCalled('Ship')->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.task.waits.waitsFor.0.skippedBy', $journal->ownerUser()->name)
                ->where('reader.task.waits.waitsFor.0.status', TaskStatus::Open->value)
                ->etc());
    }

    public function test_the_tab_asked_for_is_the_one_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task', ['task' => $task->number, 'section' => 'proofs']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.tab', 'proofs')
                ->has('reader.task.proofs')
                ->missing('reader.task.waitActions')
                ->missing('reader.task.logs')
                ->etc());
    }

    public function test_the_list_alone_opens_no_task(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('tasks.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TasksController::PAGE)->missing('reader')->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number]);
    }
}

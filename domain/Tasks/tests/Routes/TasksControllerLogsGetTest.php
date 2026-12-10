<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Http\Enums\PageData;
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
 * The owner opens a task's Logs tab by its own address.
 */
#[TestsRoute('GET', 'tasks.logs')]
final class TasksControllerLogsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_task_opens_at_its_logs_tab_with_only_that_tab_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.logs', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('task.number', (string) $task->number)
                ->where('tab', 'logs')
                ->has('logs.newest')
                ->has('olderLogs.entries', 0)
                ->where('foundLog', null)
                ->missing('proofs')
                ->missing('waitActions')
                ->missing('comments')
                ->etc());
    }

    public function test_the_logs_follow_the_tasks_event(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.logs', ['task' => $task->number]))
            ->assertViewHas('page', fn (array $page) => $page['liveProps']['logs']['listeners'][0]['events']
                === [PageData::TasksList->eventName()]);
    }

    public function test_an_older_cursor_only_reads_the_older_logs(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $cursor = $task->id.':0,0';

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.logs', ['task' => $task->number, 'logs_before' => $cursor]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
                'olderLogs',
                fn (AssertableInertia $later) => $later->where('olderLogs.before', $cursor)
                    ->missing('logs')
                    ->missing('foundLog')
                    ->etc(),
            )->etc());
    }

    public function test_no_cursor_reads_no_older_logs(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.logs', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
                'olderLogs',
                fn (AssertableInertia $later) => $later->where('olderLogs.before', '')
                    ->has('olderLogs.entries', 0)
                    ->missing('olderLogs.olderBefore')
                    ->missing('logs')
                    ->etc(),
            )->etc());
    }

    public function test_a_cursor_of_another_task_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $other = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Paint the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.logs', ['task' => $task->number, 'logs_before' => $other->id.':0,0']))
            ->assertSessionHasErrors('logs_before');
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

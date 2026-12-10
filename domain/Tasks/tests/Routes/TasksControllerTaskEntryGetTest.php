<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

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
 * A search opens a task's Logs at one line, by the line's own address.
 */
#[TestsRoute('GET', 'tasks.task-entry')]
final class TasksControllerTaskEntryGetTest extends GuardedRouteEntryTestCase
{
    private const string GONE_LINE = '01JX0000000000000000000000';

    public function test_the_logs_open_at_the_line_its_address_names_and_mark_a_line_that_is_gone(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task-entry', ['task' => $task->number, 'entry' => self::GONE_LINE]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'logs')
                ->has('logs')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number, 'entry' => self::GONE_LINE]);
    }
}

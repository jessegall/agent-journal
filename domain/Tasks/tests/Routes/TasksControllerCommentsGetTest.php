<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a task's Comments tab by its own address.
 */
#[TestsRoute('GET', 'tasks.comments')]
final class TasksControllerCommentsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_task_opens_at_its_comments_tab_with_only_that_tab_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.comments', ['task' => $task->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('target.number', (string) $task->number)
                ->where('tab', 'comments')
                ->has('comments.items')
                ->missing('logs')
                ->missing('proofs')
                ->missing('waitActions')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number]);
    }
}

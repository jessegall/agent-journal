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
 * A search opens a task's Brief at one excerpt, by the excerpt's own address.
 */
#[TestsRoute('GET', 'tasks.task-excerpt')]
final class TasksControllerTaskExcerptGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_brief_opens_at_the_excerpt_its_address_names(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock', 'Done when the dock ships.');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task-excerpt', ['task' => $task->number, 'excerpt' => 'brief-r1-c0']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'brief')
                ->has('excerpt')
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
            ->parameters(['task' => $task->number, 'excerpt' => 'brief-r1-c0']);
    }
}

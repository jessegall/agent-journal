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
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(TasksDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number, 'excerpt' => 'brief-r1-c0']);
    }
}

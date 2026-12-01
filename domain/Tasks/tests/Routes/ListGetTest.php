<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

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
 * The owner opens the list of tasks.
 */
#[TestsRoute('GET', 'tasks.list')]
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_its_filters_and_the_tasks_they_find(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(TaskFixtures::class)->createTask('An example');

        $this->actingAs($journal->ownerUser())->get(route('tasks.list', ['q' => 'example']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TasksController::PAGE)
                ->where('filters.q', 'example')
                ->where('tasks.total', 1)
                ->where('tasks.rows.0.title', 'An example')
                ->where('tasks.rows.0.status', 'open')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}

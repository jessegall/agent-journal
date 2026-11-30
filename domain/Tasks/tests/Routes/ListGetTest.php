<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Web\Creation\WindowFactory;
use Domain\Tasks\Http\Controllers\TasksController;
use Domain\Tasks\Http\Windows\TasksWindow;
use Domain\Tasks\Http\Windows\TasksWindowBuilder;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Illuminate\Http\Request;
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

    public function test_the_pane_builds_compact_rows_and_a_full_link(): void
    {
        $this->journal->owner();
        $title = 'An example';
        $this->journal->fixtures(TaskFixtures::class)->createTask($title);
        $factory = new WindowFactory($this->app);
        $factory->register(TasksWindow::class, TasksWindowBuilder::class);

        $pane = $factory->create(TasksWindow::class, Request::create('/?q=example'))->props;

        $this->assertCount(1, $pane->items);
        $this->assertSame($title, $pane->items[0]->label);
        $this->assertSame('Open', $pane->items[0]->value);
        $this->assertSame('/tasks?q=example', $pane->fullUrl);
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

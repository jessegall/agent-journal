<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Http\Middleware\Web\HandleInertiaRequests;
use App\Web\WindowStateHeader;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Illuminate\Http\Request;
use Inertia\Support\Header;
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
final class TaskGetTest extends GuardedRouteEntryTestCase
{
    public function test_home_reads_the_task_inspector_without_rebuilding_home(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        $state = json_encode([[
            'instance' => 'inspector',
            'fields' => ['page' => 'tasks.task', 'task' => (string) $task->number],
        ]], JSON_THROW_ON_ERROR);

        $version = $this->app->make(HandleInertiaRequests::class)->version(Request::create(route('home', [], false)));

        $this->actingAs($journal->ownerUser())->get(route('home'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            Header::PARTIAL_COMPONENT => 'layout/DeclaredLayout',
            Header::PARTIAL_ONLY => 'inspector',
            WindowStateHeader::STATE => rtrim(strtr(base64_encode($state), '+/', '-_'), '='),
        ])->assertInertia(fn (AssertableInertia $page) => $page
            ->where('inspector.status', 'ready')
            ->where('inspector.data.renderer', 'core:components/Page/RecipePage')
            ->has('inspector.data.root')
            ->missing('page'));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number]);
    }
}

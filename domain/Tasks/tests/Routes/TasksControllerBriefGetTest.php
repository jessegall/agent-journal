<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens a task's Brief tab by its own address.
 */
#[TestsRoute('GET', 'tasks.brief')]
final class TasksControllerBriefGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_brief_arrives_with_its_markdown_drawn_as_safe_html(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock', 'Done when **ready** <b>now</b>');

        $html = $this->actingAs($journal->ownerUser())
            ->get(route('tasks.brief', ['task' => $task->number]))
            ->inertiaProps('brief');

        $this->assertSame([true, false], [str_contains($html, '<strong>ready</strong>'), str_contains($html, '<b>')]);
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

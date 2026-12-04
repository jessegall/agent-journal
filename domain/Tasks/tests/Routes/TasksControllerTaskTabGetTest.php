<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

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
 * The owner opens a tab of a task's page by its own address.
 */
#[TestsRoute('GET', 'tasks.task-tab')]
final class TasksControllerTaskTabGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_brief_arrives_with_its_markdown_drawn_as_safe_html(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock', 'Done when **ready** <b>now</b>');

        $html = $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task-tab', ['task' => $task->number, 'tab' => 'brief']))
            ->inertiaProps('reader.task.briefHtml');

        $this->assertSame([true, false], [str_contains($html, '<strong>ready</strong>'), str_contains($html, '<b>')]);
    }

    public function test_the_tab_in_the_address_is_the_one_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $task = $journal->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        $this->actingAs($journal->ownerUser())
            ->get(route('tasks.task-tab', ['task' => $task->number, 'tab' => 'proofs']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.tab', 'proofs')
                ->has('reader.task.proofs')
                ->missing('reader.task.waitActions')
                ->missing('reader.task.logs')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->installProfiles()->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number, 'tab' => 'logs']);
    }
}

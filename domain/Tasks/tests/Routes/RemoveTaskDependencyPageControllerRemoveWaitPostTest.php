<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\Commands\RemoveTaskDependency\RemoveTaskDependencyCommand;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner takes away the wait of a task on another task.
 */
#[TestsRoute('POST', 'tasks.remove-wait')]
final class RemoveTaskDependencyPageControllerRemoveWaitPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $tasks = $journal->owner()->fixtures(TaskFixtureBuilder::class);
        $task = $tasks->createTask('Ship the dock');
        $prerequisite = $tasks->createTask('Review the dock');
        $tasks->waitFor('Ship the dock', 'Review the dock');

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number])
            ->headers(['Idempotency-Key' => 'wait-1'])
            ->payload(['prerequisite' => (string) $prerequisite->number])
            ->expects(RemoveTaskDependencyCommand::class, [
                'dependentTaskId' => $task->id,
                'prerequisiteTaskId' => $prerequisite->id,
            ]);
    }
}

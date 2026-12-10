<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Support\Data\RecordIdentity;
use Domain\Tasks\Commands\AddTaskDependency\AddTaskDependencyCommand;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner makes a task wait on another task.
 */
#[TestsRoute('POST', 'tasks.add-wait')]
final class AddTaskDependencyPageControllerAddWaitPostTest extends GuardedRouteEntryTestCase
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

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number])
            ->headers(['Idempotency-Key' => 'wait-1'])
            ->payload(['prerequisite' => (string) $prerequisite->number])
            ->reply(AddTaskDependencyCommand::class, new RecordIdentity('tasks.task-dependency', (string) Str::ulid()))
            ->expects(AddTaskDependencyCommand::class, [
                'dependentTaskId' => $task->id,
                'prerequisiteTaskId' => $prerequisite->id,
            ]);
    }
}

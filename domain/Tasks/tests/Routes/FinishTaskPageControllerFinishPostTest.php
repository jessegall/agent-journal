<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'tasks.finish')]
final class FinishTaskPageControllerFinishPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        // Only the holder of a run may finish it, so the owner starts the run first.
        $journal->run(new StartTaskCommand($task->id));

        return RouteCall::as(Caller::User)
            ->parameters(['task' => $task->number])
            ->payload(['reason' => 'Shipped.', 'revision' => 1, 'run' => 1])
            ->expects(FinishTaskCommand::class, [
                'taskId' => $task->id,
                'runNumber' => 1,
                'note' => 'Shipped.',
                'expectedRevision' => 1,
            ]);
    }
}

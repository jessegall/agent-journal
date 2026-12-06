<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes\Assignments;

use App\Actors\ActorReference;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\AssignRecord\AssignRecordCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner gives a task to an agent.
 */
#[TestsRoute('POST', 'assignments.assign')]
final class AssignRecordControllerAssignPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $builder = $journal->signedStart('Builder');
        $record = new RecordIdentity('tasks.task', $task->id);

        return RouteCall::as(Caller::User)
            ->payload([
                'recordType' => 'tasks.task',
                'recordId' => $task->id,
                'recipientType' => 'agent',
                'recipientId' => $builder->agent->id,
            ])
            ->reply(AssignRecordCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(AssignRecordCommand::class, [
                'record' => $record,
                'recipient' => AssigneeIdentity::ofActorReference(ActorReference::of($builder->agent)),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes\Assignments;

use App\Actors\ActorReference;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\Reassign\ReassignCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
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
 * The owner moves a task from the agent that holds it to another.
 */
#[TestsRoute('POST', 'assignments.reassign')]
final class ReassignRecordControllerReassignPostTest extends GuardedRouteEntryTestCase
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
        $reviewer = $journal->signedStart('Reviewer');
        $assignmentId = strtolower((string) Str::ulid());
        $record = new RecordIdentity('tasks.task', $task->id);

        return RouteCall::as(Caller::User)
            ->payload([
                'recordType' => 'tasks.task',
                'recordId' => $task->id,
                'assignmentId' => $assignmentId,
                'holderType' => 'agent',
                'holderId' => $builder->agent->id,
                'recipientType' => 'agent',
                'recipientId' => $reviewer->agent->id,
            ])
            ->reply(ReassignCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(ReassignCommand::class, [
                'selection' => $record,
                'expected' => new AssignmentReference(
                    $assignmentId,
                    new AssigneeIdentity('agent', $builder->agent->id),
                ),
                'recipient' => AssigneeIdentity::ofActorReference(ActorReference::of($reviewer->agent)),
            ]);
    }
}

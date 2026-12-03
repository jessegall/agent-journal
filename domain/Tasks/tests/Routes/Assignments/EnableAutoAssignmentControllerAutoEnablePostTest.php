<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes\Assignments;

use App\Actors\ActorReference;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;
use App\Support\Data\CandidatesReference;
use Domain\Tasks\TasksDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner gives an agent the candidates of open tasks to take on its own.
 */
#[TestsRoute('POST', 'assignments.auto.enable')]
final class EnableAutoAssignmentControllerAutoEnablePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $builder = $journal->signedStart('Builder');

        return RouteCall::as(Caller::User)
            ->payload([
                'actorType' => 'agent',
                'actorId' => $builder->agent->id,
                'assignableType' => 'tasks.task',
                'candidates' => 'tasks.open',
                'records' => [],
                'size' => 1,
                'expectedRevision' => 0,
                'target' => null,
            ])
            ->reply(EnableAutoAssignmentCommand::class, new AutoAssignmentChange(true, 1))
            ->expects(EnableAutoAssignmentCommand::class, [
                'input' => new AutoAssignmentInput(
                    new AutoAssignmentKey(ActorReference::of($builder->agent), 'tasks.task'),
                    new CandidatesReference('tasks.open', null, []),
                    1,
                ),
                'expectedRevision' => 0,
            ]);
    }
}

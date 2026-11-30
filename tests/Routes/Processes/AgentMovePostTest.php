<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Models\Agents\Agent;
use App\Models\Runs\ProcessOutput;
use App\Models\Runs\ProcessRun;
use App\Processes\Commands\MoveOutput\MoveOutputCommand;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestRunAdmissions;

/**
 * The tool call whose wait ran out moves its run on under its number; a run already numbered answers the same number.
 */
#[TestsRoute('POST', 'processes.agent.move')]
final class AgentMovePostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $run = ProcessRun::create(
            ActorReference::ofClass(Agent::class, $this->start->agent->id),
            TestRunAdmissions::of(),
        );
        ProcessOutput::create($run, 10);

        return RouteCall::as(Caller::Agent, $this->start)
            ->parameters([
                'processRun' => $run->id,
            ])
            ->payload([
                'request_key' => "move-{$run->id}",
            ])
            ->expects(MoveOutputCommand::class, [
                'runId' => $run->id,
            ]);
    }
}

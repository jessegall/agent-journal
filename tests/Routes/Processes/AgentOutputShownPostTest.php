<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\CommandRules\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent shown a run's output whole has every stream it printed kept as read.
 */
#[TestsRoute('POST', 'processes.agent.output.shown')]
final class AgentOutputShownPostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $runId = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;

        return RouteCall::as(Caller::Agent, $this->start)
            ->parameters([
                'processRun' => $runId,
            ])
            ->reply(RecordEvidenceReadsCommand::class, 1)
            ->expects(RecordEvidenceReadsCommand::class, [
                'processRunId' => $runId,
                'shownRevision' => 0,
            ]);
    }
}

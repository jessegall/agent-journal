<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.issue-evidence-permit')]
final class IssueEvidencePermitPageControllerIssueEvidencePermitPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Runner');
        $runner = ActorReference::of($agent);
        $permit = (string) Str::ulid();
        $line = 'cat composer.json';
        $folder = '/projects/journal';

        return RouteCall::as(Caller::User)
            ->payload([
                'line' => $line,
                'working_folder' => $folder,
                'runner' => $runner->text(),
                'byte_cap' => 1024,
                'seconds_cap' => 5,
                'minutes_valid' => 10,
            ])
            ->reply(IssueEvidencePermitCommand::class, new RecordIdentity('core.shell.evidence-permit', $permit))
            ->expects(IssueEvidencePermitCommand::class, [
                'line' => $line,
                'workingFolder' => $folder,
                'runner' => $runner,
                'byteCap' => 1024,
                'secondsCap' => 5,
                'minutesValid' => 10,
            ]);
    }
}

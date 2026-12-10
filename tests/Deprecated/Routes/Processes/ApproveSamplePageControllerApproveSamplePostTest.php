<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner permits a sample run of the command a request holds.
 */
#[TestsRoute('POST', 'processes.approve-sample')]
final class ApproveSamplePageControllerApproveSamplePostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $digest = $this->request()->source_digest;

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'request' => $this->requestId,
            ])
            ->payload([
                'expected_revision' => 1,
                'command_digest' => $digest,
            ])
            ->reply(ApproveSampleCommand::class, new RecordIdentity('core.shell.evidence-permit', strtolower((string) Str::ulid())))
            ->expects(ApproveSampleCommand::class, [
                'shellRequestId' => $this->requestId,
                'expectedRevision' => 1,
                'commandDigest' => $digest,
            ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.cancel-proposal')]
final class CancelRuleProposalPageControllerCancelProposalPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $proposal = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['proposal' => $proposal])
            ->reply(CancelRuleProposalCommand::class, $proposal)
            ->expects(CancelRuleProposalCommand::class, ['proposalId' => $proposal]);
    }
}

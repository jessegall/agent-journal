<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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

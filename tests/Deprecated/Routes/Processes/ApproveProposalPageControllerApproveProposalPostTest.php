<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleRevision;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner approves a rule proposal at the revisions the page showed.
 */
#[TestsRoute('POST', 'processes.approve-proposal')]
final class ApproveProposalPageControllerApproveProposalPostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $this->approvePair();
        $proposal = RuleProposal::query()->sole();

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'proposal' => $proposal->id,
            ])
            ->payload([
                'expected_revision' => 1,
                'expected_active_revision' => 0,
                'reason' => 'proven',
            ])
            ->reply(ApproveRuleProposalCommand::class, ApprovalReceipt::of(RuleRevision::query()->sole()))
            ->expects(ApproveRuleProposalCommand::class, [
                'proposalId' => $proposal->id,
            ]);
    }
}

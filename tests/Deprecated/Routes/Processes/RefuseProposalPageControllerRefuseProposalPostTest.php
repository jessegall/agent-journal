<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner rejects a rule proposal with a reason.
 */
#[TestsRoute('POST', 'processes.refuse-proposal')]
final class RefuseProposalPageControllerRefuseProposalPostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $proposal = RuleProposal::query()->sole();

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'proposal' => $proposal->id,
            ])
            ->payload([
                'reason' => 'Too wide.',
            ])
            ->reply(RefuseRuleProposalCommand::class, new RecordIdentity('core.shell.rule-proposal', $proposal->id))
            ->expects(RefuseRuleProposalCommand::class, [
                'proposalId' => $proposal->id,
                'reason' => 'Too wide.',
            ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RuleDeclarationFixture;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.revise-proposal')]
final class ReviseRuleProposalPageControllerReviseProposalPostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $proposal = $this->openAcmeRequest();
        $journal->actAs('Owner');
        $proposed = AcmeDeclaration::proposedVerify();
        $declaration = RuleDeclarationFixture::text('revise-1', $proposed);

        return RouteCall::as(Caller::User)
            ->parameters(['proposal' => $proposal->proposalId])
            ->payload(['declaration' => $declaration, 'expected_revision' => 1])
            ->reply(ReviseRuleProposalCommand::class, $proposal)
            ->expects(ReviseRuleProposalCommand::class, ['proposalId' => $proposal->proposalId, 'expectedRevision' => 1]);
    }
}

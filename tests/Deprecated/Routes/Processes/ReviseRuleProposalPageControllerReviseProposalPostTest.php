<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RuleDeclarationFixture;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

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

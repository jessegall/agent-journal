<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Models\RuleProposal;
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
        $this->openAcmeRequest();
        $proposal = RuleProposal::query()->sole();
        $proposed = AcmeDeclaration::proposedVerify();
        $declaration = RuleDeclarationFixture::text('revise-1', $proposed);

        return RouteCall::as(Caller::User)
            ->parameters(['proposal' => $proposal->id])
            ->payload(['declaration' => $declaration, 'expected_revision' => 1])
            ->reply(ReviseRuleProposalCommand::class, ProposalReceipt::of($proposal, $proposed))
            ->expects(ReviseRuleProposalCommand::class, ['proposalId' => $proposal->id, 'expectedRevision' => 1]);
    }
}

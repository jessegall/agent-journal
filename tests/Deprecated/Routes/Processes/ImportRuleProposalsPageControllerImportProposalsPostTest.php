<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;
use App\Shell\Data\ImportedProposalReceipt;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RuleDeclarationFixture;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.import-proposals')]
final class ImportRuleProposalsPageControllerImportProposalsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $declaration = RuleDeclarationFixture::text('import-1', AcmeDeclaration::proposedVerify());

        return RouteCall::as(Caller::User)
            ->payload(['declarations' => $declaration])
            ->reply(ImportRuleProposalsCommand::class, ImportedProposalReceipt::from(['receipts' => []]))
            ->expects(ImportRuleProposalsCommand::class, ['declarations' => $declaration]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;
use App\Deprecated\Shell\Data\ImportedProposalReceipt;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RuleDeclarationFixture;
use Tests\Deprecated\Support\Seeding\TestJournal;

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

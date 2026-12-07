<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleRevision;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RuleDeclarationFixture;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.save-shell-rule')]
final class SaveShellRulePageControllerSaveShellRulePostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $this->approvePair();
        $declaration = RuleDeclarationFixture::text('save-1', AcmeDeclaration::proposedVerify());
        $approved = ApprovalReceipt::of(RuleRevision::query()->sole());

        return RouteCall::as(Caller::User)
            ->payload(['declaration' => $declaration, 'expected_revision' => 1, 'reason' => 'Checked'])
            ->reply(SaveShellRuleCommand::class, $approved)
            ->expects(SaveShellRuleCommand::class, [
                'requestId' => 'save-1',
                'expectedActiveRevision' => 1,
                'reason' => 'Checked',
            ]);
    }
}

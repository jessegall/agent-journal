<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ApprovalReceipt;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Processes\RuleDeclarationFixture;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestId;

#[TestsRoute('POST', 'processes.save-shell-rule')]
final class SaveShellRulePageControllerSaveShellRulePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $declaration = RuleDeclarationFixture::text('save-1', AcmeDeclaration::proposedVerify());
        $approved = ApprovalReceipt::from(['rule_id' => TestId::of(1), 'revision' => 2, 'digest' => str_repeat('a', 64)]);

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

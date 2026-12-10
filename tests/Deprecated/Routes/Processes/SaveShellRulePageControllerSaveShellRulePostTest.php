<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RuleDeclarationFixture;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.save-shell-rule')]
final class SaveShellRulePageControllerSaveShellRulePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $declaration = RuleDeclarationFixture::text('save-1', AcmeDeclaration::proposedVerify());

        return RouteCall::as(Caller::User)
            ->payload(['declaration' => $declaration, 'expected_revision' => 1, 'reason' => 'Checked'])
            ->expects(SaveShellRuleCommand::class, [
                'requestId' => 'save-1',
                'expectedActiveRevision' => 1,
                'reason' => 'Checked',
            ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\RetireShellRule\RetireShellRuleCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner retires the rule a request uses, at the revision they read, with their reason.
 */
#[TestsRoute('POST', 'processes.retire-rule')]
final class RetireRulePageControllerRetireRulePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $ruleId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters([
                'rule' => $ruleId,
            ])
            ->payload([
                'expected_revision' => 2,
                'reason' => 'It lets too much through.',
            ])
            ->reply(RetireShellRuleCommand::class, new RecordIdentity('core.shell.classification-rule', $ruleId))
            ->expects(RetireShellRuleCommand::class, [
                'classificationRuleId' => $ruleId,
                'expectedRevision' => 2,
                'reason' => 'It lets too much through.',
            ]);
    }
}

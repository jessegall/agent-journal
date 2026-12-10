<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\ApproveRuleBundle\ApproveRuleBundleCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner approves the rule bundle a module ships, by its digest.
 */
#[TestsRoute('POST', 'processes.approve-rule-bundle')]
final class ApproveBundlePageControllerApproveRuleBundlePostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $digest = str_repeat('a', 64);

        return RouteCall::as(Caller::User)
            ->payload([
                'module' => 'acme',
                'version' => '1.0.0',
                'digest' => $digest,
            ])
            ->reply(ApproveRuleBundleCommand::class, new RecordIdentity('core.shell.module-rule-bundle', strtolower((string) Str::ulid())))
            ->expects(ApproveRuleBundleCommand::class, [
                'module' => 'acme',
                'version' => '1.0.0',
                'digest' => $digest,
            ]);
    }
}

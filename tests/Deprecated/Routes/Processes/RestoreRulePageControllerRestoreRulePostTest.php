<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner restores an earlier approved revision of the rule a request uses, as a new proposal.
 */
#[TestsRoute('POST', 'processes.restore-rule')]
final class RestoreRulePageControllerRestoreRulePostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $this->approvePair();
        $rule = ClassificationRule::query()->sole();
        $proposal = RuleProposal::query()->sole();
        $proposed = new ProposedRule($proposal->revisions()->newestRevisionFirst()->firstOrFail()->payload, '', []);

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'rule' => $rule->id,
            ])
            ->payload([
                'from_revision' => 1,
                'expected_revision' => 2,
                'request_id' => '01jd8x0g9m3qz6v4k2t7r5w1cb',
            ])
            ->reply(RestoreShellRuleCommand::class, ProposalReceipt::of($proposal, $proposed))
            ->expects(RestoreShellRuleCommand::class, [
                'classificationRuleId' => $rule->id,
                'fromRevision' => 1,
                'expectedRevision' => 2,
                'requestId' => '01jd8x0g9m3qz6v4k2t7r5w1cb',
            ]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use Domain\Rules\Commands\ApproveRule\ApproveRuleCommand;
use Domain\Rules\Commands\ProposeRule\ProposeRuleCommand;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner approves a rule an agent proposed.
 */
#[TestsRoute('PATCH', 'rules.approve')]
final class ApproveRuleControllerApprovePatchTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Planner');

        $ruleId = $journal->runAsStart(
            $start,
            new ProposeRuleCommand(
                text: 'No phase waits on the user.',
                reason: 'Agents keep forgetting it.',
                projectId: TestProjectFactory::local()->id,
            ),
        )->get()->id;

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters(['rule' => Rule::query()->findOrFail($ruleId)->number])
            ->expects(ApproveRuleCommand::class, ['ruleId' => $ruleId]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use Domain\Rules\Commands\RemoveRule\RemoveRuleCommand;
use Domain\Rules\RulesDomain;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('DELETE', 'rules.remove')]
final class RemoveRuleControllerRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->agent('Planner');
        $rules = $journal->fixtures(RuleFixtureBuilder::class);
        $rule = $rules->holdingRule('Checks', 'Run the affected checks.', 'Planner', 'Owner')->ruleCalled('Checks');

        return RouteCall::as(Caller::User)
            ->parameters(['rule' => $rule->number])
            ->expects(RemoveRuleCommand::class, ['ruleId' => $rule->id]);
    }
}

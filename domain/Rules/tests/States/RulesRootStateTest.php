<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\States;

use App\Engine\Actors\KeyedActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\RulesStore;
use Domain\Rules\States\RulesRootState;
use PhpOption\None;

#[Tests(RulesRootState::class)]
final class RulesRootStateTest extends EngineTestCase
{
    public function test_a_starting_session_gets_every_rule_that_holds_oldest_first(): void
    {
        $user = $this->actor();
        $rules = $this->domain(RulesStore::class);
        $first = $rules->create($user, new CreateRuleData('Run the judge before a commit.'));
        $rules->create($user, new CreateRuleData('Never push on Fridays.'));
        $second = $rules->create($user, new CreateRuleData('Name things plainly.'));
        $rules->update($user, $first->id, new UpdateRuleData(status: RuleStatus::Active));
        $rules->update($user, $second->id, new UpdateRuleData(status: RuleStatus::Active));
        $agent = $this->domain(ActorsStore::class)->create(KeyedActor::fresh());
        $call = new HookCall('SessionStart', '', None::create(), ['source' => 'compact'], ToolType::Other, None::create());

        $answer = $this->dispatch(new ListenHookCommand($agent->id, $call));

        $expected = "Rule {$first->number}: Run the judge before a commit.\nRule {$second->number}: Name things plainly.";
        $this->assertSame($expected, $answer->context);
    }
}

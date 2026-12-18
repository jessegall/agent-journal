<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\RulesApi;
use Domain\Rules\States\RulesRootState;

#[StateTest(RulesRootState::class)]
final class RulesRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_starting_session_gets_every_rule_that_holds_oldest_first(): void
    {
        $user = $this->actor();
        $rules = $this->domain(RulesApi::class);
        $first = $rules->create(CreateRuleData::from(['text' => 'Run the judge before a commit.']));

        $rules->create(CreateRuleData::from(['text' => 'Never push on Fridays.']));

        $second = $rules->create(CreateRuleData::from(['text' => 'Name things plainly.']));

        $rules->update($first->id, UpdateRuleData::from(['status' => RuleStatus::Active]));
        $rules->update($second->id, UpdateRuleData::from(['status' => RuleStatus::Active]));

        $agent = $this->agentActor();
        $call = new HookCall('SessionStart', '', ['source' => 'compact'], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $firstLine = __('rules.to_context_line.text', ['number' => $first->number, 'text' => $first->text]);
        $secondLine = __('rules.to_context_line.text', ['number' => $second->number, 'text' => $second->text]);
        $expected = "{$firstLine}\n{$secondLine}";

        $this->assertSame($expected, $response->context);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\States\RulesRootState;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(RulesRootState::class)]
final class RulesRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_starting_session_gets_every_rule_that_holds_oldest_first(): void
    {
        $user = $this->actor();
        $first = $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Run the judge before a commit.')));

        $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Never push on Fridays.')));

        $second = $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Name things plainly.')));

        $this->dispatch(new UpdateRuleCommand($first->id, UpdateRuleData::new(status: RuleStatus::Active)));
        $this->dispatch(new UpdateRuleCommand($second->id, UpdateRuleData::new(status: RuleStatus::Active)));

        $agent = $this->agentActor();

        $call = new HookCall(
            'SessionStart',
            ['source' => 'compact'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $firstLine = __('rules.prompts.rule', [
            'number' => $first->number,
            'id' => $first->id,
            'text' => $first->text,
        ]);

        $secondLine = __('rules.prompts.rule', [
            'number' => $second->number,
            'id' => $second->id,
            'text' => $second->text,
        ]);

        $expected = "{$firstLine}\n{$secondLine}";

        $this->assertSame($expected, $response->context->getOrElse(''));
    }
}

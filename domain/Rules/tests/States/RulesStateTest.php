<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\States;

use App\Agents\Dtos\AgentText;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Domain\Rules\Support\States\RulesState;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Domain\Rules\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * The rules state on the real engine, right above the root: it notifies the agent every active rule at the session
 * start and again after each compaction.
 */
#[TestsState(RulesState::class)]
final class RulesStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'agent_stacks',
        'shell_receipts',
        'rules',
    ];

    private const string RULE = 'Keep-the-tests-green';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->agent('Planner')->owner()->agent('Writer');
        $this->journal->fixtures(RuleFixtureBuilder::class)->holdingRule('Held', self::RULE, proposer: 'Planner');
    }

    public function test_the_active_rules_are_notified_at_the_start_and_after_each_compaction(): void
    {
        $rule = $this->journal->fixtures(RuleFixtureBuilder::class)->ruleCalled('Held');
        $reminder = AgentText::of('rules.reminder', ['number' => $rule->number, 'text' => self::RULE]);

        $this->journal->stateOn('Writer', $this->rulesState(), fn (StateHandle $rules) => $rules
            ->sessionStarted(fn (StateAssert $state) => $state->notifies($reminder)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies($reminder)->isLive()));
    }

    private function rulesState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->makeAs(RulesState::class, new SessionStart(new StackTarget($this->journal->agentCalled('Writer')->id, $this->journal->sessionOf('Writer')->id)));
    }
}

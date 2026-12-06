<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Fixtures;

use App\Bus\Exceptions\CommandAdmissionRefused;
use Domain\Rules\Commands\RemoveRule\RemoveRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleRemoved;
use Domain\Rules\Tests\TestCase;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\RefreshHookDatabase;

/**
 * A rule arranged to hold through the journal is approved by someone other than its proposer; an agent may not remove
 * it, it still holds after, and no removal is received of, while its owner's removal ends it.
 */
final class RuleFixturesTest extends TestCase
{
    use RefreshHookDatabase;

    private RuleFixtureBuilder $rules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rules = $this->journal->agent('Planner')->user('Colleague')->owner()->fixtures(RuleFixtureBuilder::class)
            ->holdingRule('Held', 'Held rule.', proposer: 'Colleague', approver: 'Owner');
    }

    public function test_an_agent_can_not_remove_a_rule_and_it_still_holds(): void
    {
        $this->journal->observeEvents(RuleRemoved::class);

        $this->journal->assertRefused(
            CommandAdmissionRefused::class,
            fn () => $this->journal->runAs('Planner', new RemoveRuleCommand($this->rules->ruleCalled('Held')->id))->get(),
        );

        $this->rules->assertHolds('Held');
        $this->journal->assertEventCount(RuleRemoved::class, 0);
    }

    public function test_the_owner_removes_the_rule(): void
    {
        $this->journal->runAs('Owner', new RemoveRuleCommand($this->rules->ruleCalled('Held')->id));

        $this->rules->assertRemoved('Held');
    }

    public function test_a_proposed_rule_is_proposed_by_its_proposer_and_does_not_hold(): void
    {
        $text = 'A new rule.';
        $rule = $this->rules->proposedRule('Idea', $text, proposer: 'Colleague')->ruleCalled('Idea');

        $this->assertSame(
            [RuleStatus::Proposed, $this->journal->userCalled('Colleague')->id, $text],
            [$rule->status, $rule->proposer_id, $rule->text],
        );

        $this->assertThrows(fn () => $this->rules->assertHolds('Idea'), AssertionFailedError::class);
    }
}

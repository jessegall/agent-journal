<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Bus\Exceptions\CommandInputInvalid;
use Domain\Rules\Commands\ProposeRule\ProposeRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Http\Support\ActiveRuleReader;
use Domain\Rules\Models\Rule;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Domain\Rules\Tests\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjectFactory;
use Tests\Support\TestText;

/**
 * An agent proposes a rule: it keeps its text, reason, proposer and the rule it would replace, and holds only once
 * approved; a rule to replace that is not there, an empty text or reason and one past its limit are refused, while a
 * text and reason at their limits are kept.
 */
#[TestsCommand(ProposeRuleCommand::class)]
final class ProposeRuleTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->actAs('Planner');
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusedProposals(): iterable
    {
        yield 'a long text' => [
            str_repeat('é', Rule::TEXT_CHARACTER_LIMIT + 1),
            'Reason',
            'text',
        ];

        yield 'an empty text' => [
            '',
            'Reason',
            'text',
        ];

        yield 'a long reason' => [
            'Text',
            str_repeat('é', Rule::REASON_CHARACTER_LIMIT + 1),
            'reason',
        ];

        yield 'an empty reason' => [
            'Text',
            '',
            'reason',
        ];
    }

    public function test_a_proposal_keeps_its_reason_proposer_and_replaced_rule_and_does_not_hold(): void
    {
        $reason = 'The old one is too vague.';
        $old = $this->journal->fixtures(RuleFixtureBuilder::class)
            ->holdingRule('Old', 'Old rule.', proposer: 'Planner', approver: 'Owner')
            ->ruleCalled('Old');

        $ruleId = $this->journal->run($this->proposal('New rule.', $reason, $old->id))->get();

        $rule = Rule::query()->findOrFail($ruleId->id);

        $this->assertSame(
            [
                RuleStatus::Proposed,
                $reason,
                $old->id,
                Agent::storedType(),
                $this->journal->agentCalled('Planner')->id,
            ],
            [$rule->status, $rule->reason, $rule->replaces_rule_id, $rule->proposer_type, $rule->proposer_id],
        );

        $this->assertSame(
            [TestText::words(AgentText::of('rules.reminder', ['number' => $old->number, 'text' => $old->text]))],
            array_map(TestText::words(...), $this->app->make(ActiveRuleReader::class)->reminders()),
        );
    }

    public function test_a_rule_to_replace_that_is_not_there_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run($this->proposal('New rule.', 'A reason.', (string) Str::ulid())),
            RuleMissing::class,
        );

        $rule = Rule::query()->count();
        $this->assertSame(0, $rule);
    }

    #[DataProvider('refusedProposals')]
    public function test_a_proposal_past_its_limit_or_empty_is_refused_naming_the_field(
        string $text,
        string $reason,
        string $field,
    ): void {
        $this->assertThrows(
            fn () => $this->journal->run($this->proposal($text, $reason)),
            CommandInputInvalid::class,
            "{$field}:",
        );

        $rule = Rule::query()->count();
        $this->assertSame(0, $rule);
    }

    public function test_a_text_and_reason_at_their_limits_are_proposed(): void
    {
        $text = str_repeat('é', Rule::TEXT_CHARACTER_LIMIT);

        $ruleId = $this->journal->run($this->proposal($text, str_repeat('é', Rule::REASON_CHARACTER_LIMIT)))->get();

        $this->assertSame($text, Rule::query()->findOrFail($ruleId->id)->text);
    }

    public function test_an_agents_proposal_is_a_rule_of_its_project(): void
    {
        $shop = $this->journal->project('Shop')->agent('Shopper', project: 'Shop')->projectCalled('Shop');
        $this->journal->actAs('Shopper');

        $ruleId = $this->journal->run(new ProposeRuleCommand(text: 'Ship on Fridays.', reason: 'Weekends are quiet.', projectId: $shop->id))->get()->id;

        $this->assertSame($shop->id, Rule::query()->findOrFail($ruleId)->project_id);
    }

    private function proposal(string $text, string $reason, string|null $replacesRuleId = null): ProposeRuleCommand
    {
        $projectId = TestProjectFactory::ownerOf($this->journal->agentCalled('Planner'))->projectId();

        return new ProposeRuleCommand(text: $text, reason: $reason, projectId: $projectId, replacesRuleId: $replacesRuleId);
    }
}

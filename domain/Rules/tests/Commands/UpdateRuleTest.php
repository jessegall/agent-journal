<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleUpdated;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Resources\RuleResource;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateRuleCommand::class)]
final class UpdateRuleTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_WRITE_SHORT_SENTENCES = 'Write short sentences.';

    public function test_the_segments_given_change(): void
    {
        $rule = $this->rule();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateRuleCommand($rule->id, UpdateRuleData::new(self::SAMPLE_WRITE_SHORT_SENTENCES)),
        );

        $this->assertSame(self::SAMPLE_WRITE_SHORT_SENTENCES, $updated->text);
        $this->assertRaised(RuleUpdated::class);
    }

    public function test_an_ended_rule_stays_ended(): void
    {
        $rule = $this->rule();
        $actor = $this->actor()->actorId();

        $this->dispatch(new UpdateRuleCommand($rule->id, UpdateRuleData::fromRuleStatus(RuleStatus::Refused)));

        $moved = new UpdateRuleCommand($rule->id, UpdateRuleData::fromRuleStatus(RuleStatus::Active));

        $this->assertThrows(fn () => $this->dispatch($moved), RuleRefused::class);
    }

    public function test_an_agent_changes_a_proposed_rule_and_approves_none(): void
    {
        $rule = $this->rule();
        $agent = $this->agentActor();

        $this->asActor($agent, function () use ($rule): void {
            $this->dispatch(new UpdateRuleCommand($rule->id, UpdateRuleData::new(self::SAMPLE_WRITE_SHORT_SENTENCES)));

            $approval = new UpdateRuleCommand($rule->id, UpdateRuleData::fromRuleStatus(RuleStatus::Active));

            $this->assertThrows(fn () => $this->dispatch($approval), RuleRefused::class);
        });

        $this->assertDatabaseHas('rules', [
            'id' => $rule->id,
            'status' => RuleStatus::Proposed,
            'text' => self::SAMPLE_WRITE_SHORT_SENTENCES,
        ]);
    }

    public function test_only_a_user_changes_a_rule_that_holds(): void
    {
        $rule = $this->rule();

        $this->dispatch(new UpdateRuleCommand($rule->id, UpdateRuleData::fromRuleStatus(RuleStatus::Active)));

        $changes = [
            UpdateRuleData::new(self::SAMPLE_WRITE_SHORT_SENTENCES),
            UpdateRuleData::fromRuleStatus(RuleStatus::Refused),
        ];

        $this->asActor($this->agentActor(), function () use ($rule, $changes): void {
            foreach ($changes as $change) {
                $this->assertThrows(
                    fn () => $this->dispatch(new UpdateRuleCommand($rule->id, $change)),
                    RuleRefused::class,
                );
            }
        });

        $changed = $this->dispatch(new UpdateRuleCommand($rule->id, $changes[0]));

        $this->assertSame(self::SAMPLE_WRITE_SHORT_SENTENCES, $changed->text);
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}

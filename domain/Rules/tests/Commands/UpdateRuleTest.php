<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleUpdated;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Resources\RuleResource;

#[CommandTest(UpdateRuleCommand::class)]
final class UpdateRuleTest extends EngineTestCase
{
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

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}

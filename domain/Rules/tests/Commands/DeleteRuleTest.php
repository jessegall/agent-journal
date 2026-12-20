<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Resources\RuleResource;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteRuleCommand::class)]
final class DeleteRuleTest extends EngineTestCase
{
    public function test_the_rule_goes(): void
    {
        $rule = $this->rule();

        $this->recordEvents();

        $this->dispatch(new DeleteRuleCommand($rule->id));

        $this->assertDatabaseCount('rules', 0);
        $this->assertRaised(RuleDeleted::class);
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}

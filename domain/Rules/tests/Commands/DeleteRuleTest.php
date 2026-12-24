<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Exceptions\RuleRefused;
use Domain\Rules\Resources\RuleResource;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteRuleCommand::class)]
final class DeleteRuleTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_rule_goes(): void
    {
        $rule = $this->rule();

        $this->recordEvents();

        $this->dispatch(new DeleteRuleCommand($rule->id));

        $this->assertDatabaseCount('rules', 0);
        $this->assertRaised(RuleDeleted::class);
    }

    public function test_only_a_user_deletes_a_rule_that_holds(): void
    {
        $rule = $this->rule();

        $this->dispatch(new UpdateRuleCommand($rule->id, UpdateRuleData::fromRuleStatus(RuleStatus::Active)));

        $this->asActor($this->agentActor(), function () use ($rule): void {
            $this->assertThrows(fn () => $this->dispatch(new DeleteRuleCommand($rule->id)), RuleRefused::class);
        });

        $this->assertDatabaseCount('rules', 1);

        $this->dispatch(new DeleteRuleCommand($rule->id));

        $this->assertDatabaseCount('rules', 0);
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}

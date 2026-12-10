<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Events\RuleDeleted;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesStore;

#[Tests(DeleteRuleCommand::class)]
final class DeleteRuleTest extends EngineTestCase
{
    public function test_the_rule_goes(): void
    {
        $rule = $this->rule();
        $this->recordEvents();

        $this->dispatch(new DeleteRuleCommand($this->actor()->getKey(), $rule->id));

        $this->assertDatabaseCount('rules', 0);
        $this->assertRaised(RuleDeleted::class);
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesStore::class)->create($this->actor(), new CreateRuleData('Write plain English.'));
    }
}

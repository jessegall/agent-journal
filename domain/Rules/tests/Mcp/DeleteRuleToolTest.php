<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Resources\RuleResource;

#[ToolTest(DeleteRuleTool::class)]
final class DeleteRuleToolTest extends EngineTestCase
{
    public function test_the_rule_goes(): void
    {
        $rule = $this->rule();

        JournalServer::tool(DeleteRuleTool::class, ['rule' => $rule->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('rules', ['id' => $rule->id]);
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}

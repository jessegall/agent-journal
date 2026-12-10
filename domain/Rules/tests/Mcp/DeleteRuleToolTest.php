<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesDomain;

#[Tests(DeleteRuleTool::class)]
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
        return $this->domain(RulesDomain::class)->create($this->actor(), new CreateRuleData('Write plain English.'));
    }
}

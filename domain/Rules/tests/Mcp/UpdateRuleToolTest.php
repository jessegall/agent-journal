<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesDomain;

#[Tests(UpdateRuleTool::class)]
final class UpdateRuleToolTest extends EngineTestCase
{
    public function test_the_rule_changes(): void
    {
        $rule = $this->rule();

        JournalServer::tool(UpdateRuleTool::class, ['rule' => $rule->id, 'text' => 'Write short sentences.'])->assertHasNoErrors();

        $this->assertDatabaseHas('rules', ['id' => $rule->id, 'text' => 'Write short sentences.']);
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesDomain::class)->create($this->actor(), new CreateRuleData('Write plain English.'));
    }
}
